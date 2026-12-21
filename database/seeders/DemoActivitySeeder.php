<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Announcement\Actions\SaveAnnouncement;
use App\Domain\Approval\Enums\ApprovalActionType as Act;
use App\Domain\Approval\Enums\ApprovalStatus;
use App\Domain\Approval\Models\ApprovalRequest;
use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Attendance\Actions\RecordAttendance;
use App\Domain\Attendance\Enums\HolidayType;
use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Models\Holiday;
use App\Domain\Attendance\Services\DailyStatusCalculator;
use App\Domain\Attendance\Services\WorkdayCalendar;
use App\Domain\BusinessTrip\Actions\SaveBusinessTrip;
use App\Domain\BusinessTrip\Actions\SubmitBusinessTrip;
use App\Domain\Document\Actions\UploadDocument;
use App\Domain\Employee\Models\Employee;
use App\Domain\Leave\Actions\SubmitLeaveRequest;
use App\Domain\Leave\Models\LeaveType;
use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Overtime\Actions\SubmitOvertimeRequest;
use App\Domain\Payroll\Enums\PayrollRunType;
use App\Domain\Payroll\Services\PayrollRunService;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Services\PerformanceService;
use App\Domain\Permission\Actions\SubmitPermissionRequest;
use App\Domain\Recruitment\Actions\ApplyToPosting;
use App\Domain\Recruitment\Actions\MoveApplicationStage;
use App\Domain\Recruitment\Actions\SubmitJobRequisition;
use App\Domain\Recruitment\Models\JobPosting;
use App\Domain\Training\Actions\RegisterForTraining;
use App\Domain\Training\Models\Training;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Data contoh tiap modul (HANYA local/staging, sintetis). Memakai Action/Service yang ada agar aturan bisnis & approval berjalan;
 * waktu relatif ke now(). Jalan SETELAH DemoOrganizationSeeder. Tidak idempotent: lewati bila sudah ada absensi.
 *
 * Absensi: RecordAttendance membaca jam server, jadi dipanggil dengan Carbon::setTestNow per waktu (tanpa Action permintaan HTTP).
 */
class DemoActivitySeeder extends Seeder
{
    private const TZ = 'Asia/Jakarta';

    private WorkdayCalendar $calendar;

    public function run(): void
    {
        if (app()->isProduction() || ! Employee::query()->exists() || Attendance::query()->exists()) {
            return;
        }

        Model::preventLazyLoading(false); // Action/Service memuat relasi secara lazy; seeder bukan request
        $this->holidays();
        $this->calendar = app(WorkdayCalendar::class);
        $this->attendance();
        $this->requests();
        $this->payroll();
        $this->performance();
        $this->announcements();
        $this->document();
        $this->recruitment();
        $this->training();
    }

    private function user(string $email): User
    {
        return User::query()->where('email', "$email@demo.test")->firstOrFail();
    }

    private function emp(string $email): Employee
    {
        return $this->user($email)->employee ?? throw new \RuntimeException("$email bukan karyawan");
    }

    /** TODO(verify): tanggal resmi libur nasional tahun berjalan (SKB 3 Menteri). */
    private function holidays(): void
    {
        $year = now()->year;
        foreach (["$year-01-01" => 'Tahun Baru Masehi', "$year-08-17" => 'Hari Kemerdekaan RI', "$year-12-25" => 'Hari Raya Natal'] as $date => $name) {
            Holiday::query()->firstOrCreate(['date' => $date], ['name' => $name, 'type' => HolidayType::NATIONAL]);
        }
    }

    /** @return list<CarbonImmutable> n hari kerja terakhir sebelum hari ini, urut lama → baru */
    private function lastWorkdays(int $n): array
    {
        $days = [];
        for ($d = CarbonImmutable::today(self::TZ)->subDay(); count($days) < $n; $d = $d->subDay()) {
            if ($this->calendar->isWorkday(null, $d)) {
                array_unshift($days, $d);
            }
        }

        return $days;
    }

    private function nextWorkday(int $afterDays): CarbonImmutable
    {
        $d = CarbonImmutable::today(self::TZ)->addDays($afterDays);
        while (! $this->calendar->isWorkday(null, $d)) {
            $d = $d->addDay();
        }

        return $d;
    }

    /** 5 hari kerja terakhir: mayoritas hadir, 2 telat (karyawan #4 hari 2, #8 hari 4), 1 alpha (karyawan #6 hari 3). */
    private function attendance(): void
    {
        config(['hcms.attendance.photo_required' => false]); // seeder tidak punya foto selfie
        $record = app(RecordAttendance::class);
        $status = app(DailyStatusCalculator::class);
        $days = $this->lastWorkdays(5);
        $geo = ['latitude' => -6.9175, 'longitude' => 107.6191, 'accuracy' => 10.0];
        $at = fn (CarbonImmutable $day, string $time) => Carbon::setTestNow(CarbonImmutable::parse($day->toDateString()." $time", self::TZ));

        foreach (Employee::query()->orderBy('employee_number')->get() as $i => $employee) {
            foreach ($days as $d => $day) {
                if ($i === 5 && $d === 2) {
                    Carbon::setTestNow(); // jam asli: hari itu sudah lewat
                    $status->recompute($employee, $day->toDateString()); // tanpa check-in & hari lewat → ALPHA

                    continue;
                }
                $late = ($i === 3 && $d === 1) || ($i === 7 && $d === 3);
                $at($day, $late ? '08:05' : sprintf('07:%02d', 10 + ($i + $d) % 15));
                $record->checkIn($employee, $geo);
                $at($day, sprintf('16:%02d', 35 + ($i * 3 + $d) % 20));
                $record->checkOut($employee, $geo);
            }
        }
        Carbon::setTestNow();
        config(['hcms.attendance.photo_required' => true]);
    }

    /** Selesaikan approval langkah demi langkah memakai approver sebenarnya (atasan / pemegang role step). */
    private function approveAll(object $approvable): void
    {
        $approvals = app(ApprovalService::class);
        for ($i = 0; $i < 6; $i++) {
            $request = ApprovalRequest::query()->where('approvable_type', $approvable->getMorphClass())->where('approvable_id', $approvable->getKey())->firstOrFail();
            if ($request->status !== ApprovalStatus::PENDING) {
                return;
            }
            $actor = $request->current_role
                ? User::role($request->current_role)->where('id', '!=', $request->requester()->value('user_id'))->orderBy('id')->firstOrFail()
                : User::query()->findOrFail($request->current_approver_id);
            $approvals->act($request, $actor, Act::APPROVE);
        }
    }

    private function requests(): void
    {
        $annual = LeaveType::query()->where('code', 'ANNUAL')->firstOrFail();
        [$a, $b, $c, $d] = [$this->emp('employee'), $this->emp('hr.admin'), $this->emp('payroll.officer'), $this->emp('payroll.approver')];
        $day = fn (int $after) => $this->nextWorkday($after)->toDateString();

        // Cuti: satu hari per pengajuan (hindari cuti lintas tahun di akhir Desember).
        $leave = app(SubmitLeaveRequest::class);
        $this->approveAll($leave->handle($c, $c->user, ['leave_type_id' => $annual->id, 'start_date' => $day(5), 'end_date' => $day(5), 'reason' => 'Keperluan keluarga']));
        $leave->handle($a, $a->user, ['leave_type_id' => $annual->id, 'start_date' => $day(8), 'end_date' => $day(8), 'reason' => 'Urusan pribadi']);

        app(SubmitPermissionRequest::class)->handle($d, $d->user, ['type' => 'PERSONAL', 'date' => $day(3), 'start_time' => '10:00', 'end_time' => '12:00', 'reason' => 'Keperluan administrasi']);

        $overtime = app(SubmitOvertimeRequest::class);
        $this->approveAll($overtime->handle($b, $b->user, ['date' => $day(2), 'start_time' => '17:00', 'end_time' => '19:00', 'reason' => 'Penyelesaian laporan bulanan']));
        $overtime->handle($a, $a->user, ['date' => $day(4), 'start_time' => '17:00', 'end_time' => '19:00', 'reason' => 'Dukungan kegiatan produksi']);

        $trip = app(SaveBusinessTrip::class)->handle($a, [
            'destination' => 'Surabaya', 'is_overseas' => false, 'purpose' => 'Koordinasi dengan unit cabang',
            'depart_date' => $day(10), 'return_date' => $this->nextWorkday(12)->toDateString(),
            'costs' => ['TRANSPORT' => 1_500_000, 'ACCOMMODATION' => 1_200_000],
        ]);
        app(SubmitBusinessTrip::class)->handle($trip, $a->user);
    }

    private function payroll(): void
    {
        $last = CarbonImmutable::now()->subMonthNoOverflow();
        $service = app(PayrollRunService::class);
        $officer = $this->user('payroll.officer');
        $run = $service->createRun($service->createPeriod($last->year, $last->month), PayrollRunType::REGULAR, $officer);
        $service->calculate($run, $officer); // dibiarkan CALCULATED; jangan lock
    }

    private function performance(): void
    {
        $service = app(PerformanceService::class);
        $hr = $this->user('hr.admin');
        $period = PerformancePeriod::query()->create([
            'name' => 'Penilaian Kinerja Kuartal '.now()->quarter.' '.now()->year,
            'start_date' => now()->startOfQuarter()->toDateString(), 'end_date' => now()->endOfQuarter()->toDateString(), 'status' => 'DRAFT',
        ]);
        $service->openPeriod($period, $hr);

        foreach (['employee', 'manager'] as $email) {
            $review = $period->reviews()->where('employee_id', $this->emp($email)->id)->firstOrFail();
            $service->setTargets($review, $hr, [
                ['name' => 'Capaian target kerja', 'weight' => 60, 'target' => 100, 'unit' => '%', 'polarity' => 'HIGHER_BETTER'],
                ['name' => 'Jumlah temuan kualitas', 'weight' => 40, 'target' => 5, 'unit' => 'temuan', 'polarity' => 'LOWER_BETTER'],
            ]);
        }
    }

    private function announcements(): void
    {
        $save = app(SaveAnnouncement::class);
        $hr = $this->user('hr.admin');
        $save->handle(null, $hr, ['title' => 'Selamat datang di HCMS', 'body_html' => '<p>Gunakan menu di samping untuk absensi, cuti, dan slip gaji.</p>', 'is_pinned' => true]);
        $save->handle(null, $hr, [
            'title' => 'Jadwal inspeksi keselamatan Direktorat Produksi', 'body_html' => '<p>Inspeksi keselamatan kerja berlangsung pekan depan.</p>',
            'audience' => ['units' => [OrgUnit::query()->where('code', 'DIR-PROD')->value('code')], 'bod_levels' => []],
        ]);
    }

    private function document(): void
    {
        Storage::disk('local')->makeDirectory('demo');
        $path = Storage::disk('local')->path('demo/kontrak-demo.pdf');
        file_put_contents($path, self::pdf('Kontrak Kerja (data contoh)'));
        $employee = $this->emp('employee');
        app(UploadDocument::class)->handle($employee, $this->user('hr.admin'), new UploadedFile($path, 'kontrak-demo.pdf', 'application/pdf', null, true), [
            'category' => 'CONTRACT', 'title' => 'Kontrak Kerja (contoh)', 'number' => 'KTR/DEMO/0001',
            'issued_at' => '2020-01-01', 'expires_at' => now()->addYear()->toDateString(),
        ]);
        Storage::disk('local')->delete('demo/kontrak-demo.pdf');
    }

    private function recruitment(): void
    {
        $manager = $this->user('manager');
        $requisition = app(SubmitJobRequisition::class)->handle($manager, [
            'org_unit_id' => OrgUnit::query()->where('code', 'DEP-PROD')->value('id'), 'position_id' => null, 'quantity' => 2, 'reason' => 'Penambahan kapasitas produksi',
        ]);
        $this->approveAll($requisition);

        $posting = JobPosting::query()->create([
            'requisition_id' => $requisition->id, 'title' => 'Staf Produksi', 'description' => 'Mendukung operasional lini produksi (lowongan contoh).',
            'is_public' => true, 'open_date' => now()->subDay()->toDateString(), 'close_date' => now()->addDays(30)->toDateString(),
        ]);

        $apply = app(ApplyToPosting::class);
        $cv = tempnam(sys_get_temp_dir(), 'cv');
        file_put_contents($cv, self::pdf('CV contoh'));
        $apps = [];
        foreach (['Calon Satu' => 'calon1@demo.test', 'Calon Dua' => 'calon2@demo.test'] as $name => $email) {
            $apps[] = $apply->handle($posting, ['name' => $name, 'email' => $email, 'phone' => null], new UploadedFile($cv, 'cv.pdf', 'application/pdf', null, true));
            file_put_contents($cv, self::pdf('CV contoh'));
        }
        @unlink($cv);
        app(MoveApplicationStage::class)->handle($apps[0], $this->user('hr.recruiter'), 'INTERVIEW', 'Lolos tes administrasi');
    }

    private function training(): void
    {
        $k1 = Training::query()->create(['title' => 'Dasar Keselamatan Kerja', 'provider' => null, 'type' => 'INTERNAL', 'start_date' => now()->addMonth()->toDateString(), 'end_date' => now()->addMonth()->addDays(1)->toDateString(), 'quota' => 25, 'cost' => 0]);
        Training::query()->create(['title' => 'Kepemimpinan Dasar', 'provider' => 'Lembaga Pelatihan Contoh', 'type' => 'EXTERNAL', 'start_date' => now()->addMonths(2)->toDateString(), 'end_date' => now()->addMonths(2)->addDays(2)->toDateString(), 'quota' => 15, 'cost' => 3_000_000]);
        $e = $this->emp('employee');
        app(RegisterForTraining::class)->handle($k1, $e, $e->user);
    }

    /** PDF satu halaman minimal yang valid (xref dihitung). */
    private static function pdf(string $text): string
    {
        $objs = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 144] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>'];
        $stream = "BT /F1 14 Tf 20 70 Td ($text) Tj ET";
        $objs[] = '<< /Length '.strlen($stream)." >>\nstream\n$stream\nendstream";
        $objs[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $out = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objs as $n => $o) {
            $offsets[] = strlen($out);
            $out .= ($n + 1)." 0 obj\n$o\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n0 ".(count($objs) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $out .= sprintf("%010d 00000 n \n", $o);
        }

        return $out."trailer\n<< /Size ".(count($objs) + 1)." /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }
}
