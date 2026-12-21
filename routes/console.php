<?php

use App\Domain\Attendance\Services\DailyStatusCalculator;
use App\Domain\Document\Actions\RemindExpiringDocuments;
use App\Domain\Employee\Models\Employee;
use App\Domain\Leave\Models\LeaveBalance;
use App\Domain\Leave\Services\LeaveBalanceService;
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
