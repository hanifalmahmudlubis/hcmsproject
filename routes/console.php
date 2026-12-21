<?php

use App\Domain\Attendance\Services\DailyStatusCalculator;
use App\Domain\Employee\Models\Employee;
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
