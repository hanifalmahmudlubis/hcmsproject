<?php

declare(strict_types=1);

namespace App\Domain\Approval\Actions;

use App\Domain\Approval\Enums\ApproverType;
use App\Domain\Approval\Models\ApprovalFlow;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Simpan flow: step lama diganti seluruhnya dalam satu transaksi + audit log (docs/04 §2).
 * Pengajuan yang sedang berjalan tetap aman: engine mencari step berikutnya via sequence > current.
 */
class SaveApprovalFlow
{
    /**
     * Untuk step USER, approver_value masuk sebagai public_id user lalu dikonversi ke id.
     *
     * @param  array<string, mixed>  $data  name?, steps[] (sequence, name, approver_type, approver_value, condition, sla_hours)
     */
    public function handle(ApprovalFlow $flow, array $data, User $actor): ApprovalFlow
    {
        return DB::transaction(function () use ($flow, $data, $actor) {
            $before = $flow->exists ? $flow->steps()->get()->toArray() : [];

            $flow->fill(['name' => $data['name'] ?? $flow->name, 'is_active' => true])->save();
            $flow->steps()->delete();

            $userIds = User::query()->whereIn('public_id', collect($data['steps'])
                ->where('approver_type', ApproverType::USER->value)->pluck('approver_value'))->pluck('id', 'public_id');

            $flow->steps()->createMany(collect($data['steps'])->sortBy('sequence')->map(fn (array $s) => [
                'sequence' => $s['sequence'],
                'name' => $s['name'],
                'approver_type' => $s['approver_type'],
                'approver_value' => match ($s['approver_type']) {
                    ApproverType::USER->value => (string) $userIds[$s['approver_value']],
                    ApproverType::DIRECT_SUPERIOR->value => null,
                    default => $s['approver_value'],
                },
                'condition' => $s['condition'] ?? null,
                'sla_hours' => $s['sla_hours'] ?? null,
            ])->values()->all());

            $flow->load('steps');
            activity('approval')->performedOn($flow)->causedBy($actor)->event('flow_updated')
                ->withProperties(['before' => $before, 'after' => $flow->steps->toArray()])->log('flow_updated');

            return $flow;
        });
    }
}
