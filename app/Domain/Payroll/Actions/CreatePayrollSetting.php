<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Actions;

use App\Domain\Payroll\Models\PayrollSetting;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** Versi baru pengaturan (bukan edit): riwayat tarif tetap utuh, berlaku per effective_from (docs/05 §1.3). */
class CreatePayrollSetting
{
    /** @param array{key: string, effective_from: string, value: array<string, mixed>} $data */
    public function handle(array $data, User $actor): PayrollSetting
    {
        try {
            // Transaksi = savepoint bila dipanggil di dalam transaksi lain (Postgres membatalkan transaksi saat unique violation).
            $setting = DB::transaction(fn () => PayrollSetting::query()->create($data));
        } catch (UniqueConstraintViolationException) {
            throw DomainError::conflict('PAYROLL_SETTING_EXISTS', __('Pengaturan ":key" berlaku :date sudah ada.', ['key' => $data['key'], 'date' => $data['effective_from']]));
        }

        activity()->performedOn($setting)->causedBy($actor)->event('payroll.setting_created')
            ->withProperties(['key' => $setting->key, 'effective_from' => $data['effective_from'], 'value' => $setting->value])->log('payroll.setting_created');

        return $setting;
    }
}
