<?php

use App\Domain\Approval\Actions\EscalateApprovals;
use App\Domain\Attendance\Services\DailyStatusCalculator;
use App\Domain\Document\Actions\RemindExpiringDocuments;
use App\Domain\Employee\Models\Employee;
use App\Domain\Leave\Models\LeaveBalance;
use App\Domain\Leave\Services\LeaveBalanceService;
use App\Domain\Recruitment\Actions\AnonymizeCandidates;
use App\Domain\Training\Models\Certification;
use App\Domain\Training\Notifications\CertificationExpiring;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// FR-ATT-12: tandai status harian (ALPHA dll.) untuk hari kemarin. Idempotent → aman dijalankan ulang.
Artisan::command('attendance:mark-daily {date? : Y-m-d, default kemarin}', function (DailyStatusCalculator $calculator) {
    $date = $this->argument('date') ?? now(config('hcms.display_timezone'))->subDay()->toDateString();
    $count = 0;
    Employee::query()->where('status', 'ACTIVE')->whereDate('join_date', '<=', $date)
        ->with(['workSchedule', 'workLocation'])
        ->chunkById(200, function ($employees) use ($calculator, $date, &$count) {
            foreach ($employees as $employee) {
                $count += $calculator->recompute($employee, $date) ? 1 : 0;
            }
        });
    $this->info("Status harian $date diperbarui untuk $count karyawan.");
})->purpose('Hitung ulang status kehadiran harian (ALPHA/CUTI/IZIN/DINAS/LIBUR)');

Schedule::command('attendance:mark-daily')->dailyAt('01:00')->timezone(config('hcms.display_timezone'))->withoutOverlapping();

// FR-LV-03: tutup tahun saldo cuti → saldo tahun berikutnya + carry-over (maks & kedaluwarsa di config hcms.leave). Idempotent.
Artisan::command('leave:rollover {year : tahun yang ditutup}', function (LeaveBalanceService $service) {
    $count = 0;
    LeaveBalance::query()->where('year', (int) $this->argument('year'))->with(['employee', 'leaveType'])
        ->whereHas('leaveType', fn ($q) => $q->where('deducts_balance', true))
        ->chunkById(200, function ($balances) use ($service, &$count) {
            foreach ($balances as $balance) {
                $service->rollover($balance, $balance->employee, $balance->leaveType);
                $count++;
            }
        });
    $this->info("Saldo cuti $count baris di-rollover ke tahun ".((int) $this->argument('year') + 1).'.');
})->purpose('Rollover saldo cuti tahunan + carry-over');

Schedule::command('leave:rollover', [now(config('hcms.display_timezone'))->subYear()->year])->yearlyOn(1, 1, '00:30')->timezone(config('hcms.display_timezone'));

// FR-DOC-04: pengingat dokumen kedaluwarsa H-30 & H-7 (idempotent per dokumen/H-n/penerima).
Artisan::command('documents:remind-expiring', fn (RemindExpiringDocuments $remind) => $this->info('Pengingat dokumen terkirim: '.$remind->handle()))
    ->purpose('Kirim notifikasi dokumen yang segera kedaluwarsa');

Schedule::command('documents:remind-expiring')->dailyAt('07:00')->timezone(config('hcms.display_timezone'))->withoutOverlapping();

// FR-REC-05: anonimisasi data kandidat setelah masa retensi PDP (config hcms.recruitment.retention_days). Idempotent.
Artisan::command('recruitment:anonymize {--days= : timpa retention_days}', function (AnonymizeCandidates $anonymize) {
    $count = $anonymize->handle($this->option('days') === null ? null : (int) $this->option('days'));
    $this->info("$count kandidat dianonimkan.");
})->purpose('Anonimkan kandidat yang melewati masa retensi (UU PDP)');

Schedule::command('recruitment:anonymize')->dailyAt('02:00')->timezone(config('hcms.display_timezone'))->withoutOverlapping();

// FR-TRN-04: ingatkan sertifikasi yang kedaluwarsa H-60/H-30 (config hcms.training.expiry_reminder_days) ke pemilik + HR pelatihan.
Artisan::command('certifications:remind-expiring', function () {
    $today = now(config('hcms.display_timezone'))->startOfDay()->toImmutable();
    $managers = User::permission('training.manage')->get();
    $sent = 0;
    foreach (config('hcms.training.expiry_reminder_days') as $days) {
        Certification::query()->with('employee.user')->whereDate('expires_at', $today->addDays($days)->toDateString())->each(function ($cert) use ($managers, $days, $today, &$sent) {
            foreach ($managers->concat([$cert->employee->user])->filter()->unique('id') as $user) {
                $done = $user->notifications()->where('type', CertificationExpiring::class)->where('created_at', '>=', $today->utc()) // created_at disimpan UTC
                    ->whereRaw("(data::jsonb)->>'certification_id' = ? and (data::jsonb)->>'days' = ?", [$cert->public_id, (string) $days])->exists();
                if (! $done) {
                    $user->notify(new CertificationExpiring($cert, $days));
                    $sent++;
                }
            }
        });
    }
    $this->info("$sent pengingat sertifikasi dikirim.");
})->purpose('Kirim pengingat sertifikasi yang segera kedaluwarsa (H-60/H-30)');

Schedule::command('certifications:remind-expiring')->dailyAt('07:00')->timezone(config('hcms.display_timezone'))->withoutOverlapping();

// FR-APV-06: eskalasi approval — reminder setelah SLA, pindah ke atasan setelah 2× SLA (idempotent per step).
Artisan::command('approvals:escalate', fn (EscalateApprovals $escalate) => $this->info('Approval diproses: '.json_encode($escalate->handle())))
    ->purpose('Kirim reminder / eskalasi approval yang melewati SLA');

Schedule::command('approvals:escalate')->hourly()->withoutOverlapping();
