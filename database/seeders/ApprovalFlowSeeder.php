<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Approval\Enums\ApprovalRequestType as T;
use App\Domain\Approval\Enums\ApproverType as A;
use App\Domain\Approval\Models\ApprovalFlow;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Flow approval default (docs/04 §4 & §8) — data referensi, konfigurable lewat Pengaturan > Alur Approval.
 * Idempotent: flow aktif yang sudah ada (mungkin sudah diubah admin) tidak ditimpa.
 */
class ApprovalFlowSeeder extends Seeder
{
    public function run(): void
    {
        $superior = ['Atasan langsung', A::DIRECT_SUPERIOR, null, null];

        $flows = [
            T::LEAVE->value => ['Cuti', [
                $superior,
                ['BOD-2', A::SUPERIOR_AT_LEVEL, '2', ['field' => 'days', 'op' => '>', 'value' => 5]],
                ['HRD', A::ROLE, 'hr_admin', null],
            ]],
            T::PERMISSION->value => ['Izin', [$superior]],
            T::OVERTIME->value => ['Lembur', [
                $superior,
                // TODO(verify): docs/04 §8 "hari libur ATAU > 3 jam" butuh OR; operator v1 (docs/04 §2) belum punya OR.
                ['BOD-2', A::SUPERIOR_AT_LEVEL, '2', ['any' => [
                    ['field' => 'is_holiday', 'op' => '==', 'value' => true],
                    ['field' => 'hours', 'op' => '>', 'value' => 3],
                ]]],
            ]],
            T::ATTENDANCE_CORRECTION->value => ['Koreksi Absen', [$superior, ['HRD', A::ROLE, 'hr_admin', null]]],
            T::BUSINESS_TRIP->value => ['Perjalanan Dinas', [
                $superior,
                ['BOD-2', A::SUPERIOR_AT_LEVEL, '2', ['field' => 'total_amount', 'op' => '>', 'value' => 10_000_000]],
                ['BOD-1', A::SUPERIOR_AT_LEVEL, '1', ['field' => 'total_amount', 'op' => '>', 'value' => 50_000_000]],
                ['BOD', A::SUPERIOR_AT_LEVEL, '0', ['field' => 'is_overseas', 'op' => '==', 'value' => true]],
                ['Keuangan', A::ROLE, 'finance', null],
            ]],
            T::TRAINING->value => ['Pelatihan', [$superior, ['HR Pelatihan', A::ROLE, 'hr_training', null]]],
            T::MPP->value => ['Permintaan Tenaga Kerja', [
                ['BOD-1 unit', A::SUPERIOR_AT_LEVEL, '1', null],
                ['HRD', A::ROLE, 'hr_admin', null],
                // TODO(verify): docs/04 §8 menyebut Direktur SDM (jabatan spesifik); sementara role bod.
                ['Direktur SDM', A::ROLE, 'bod', null],
            ]],
        ];

        DB::transaction(function () use ($flows): void {
            foreach ($flows as $type => [$name, $steps]) {
                $flow = ApprovalFlow::query()->firstOrCreate(
                    ['request_type' => $type, 'is_active' => true],
                    ['name' => $name, 'escalation_enabled' => true],
                );

                if (! $flow->wasRecentlyCreated) {
                    continue;
                }

                foreach ($steps as $i => [$stepName, $approverType, $value, $condition]) {
                    $flow->steps()->create([
                        'sequence' => $i + 1,
                        'name' => $stepName,
                        'approver_type' => $approverType,
                        'approver_value' => $value,
                        'condition' => $condition,
                    ]);
                }
            }
        });
    }
}
