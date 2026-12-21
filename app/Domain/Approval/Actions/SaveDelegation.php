<?php

declare(strict_types=1);

namespace App\Domain\Approval\Actions;

use App\Domain\Approval\Models\ApprovalDelegation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Buat / hapus delegasi approval (docs/04 §7). Tidak boleh tumpang tindih untuk delegator + jenis yang sama. */
class SaveDelegation
{
    /** @param array{delegatee_id: int, request_type: ?string, start_date: string, end_date: string} $data */
    public function create(User $delegator, array $data): ApprovalDelegation
    {
        return DB::transaction(function () use ($delegator, $data) {
            User::query()->whereKey($delegator->id)->lockForUpdate()->first(); // serialisasi cek overlap per delegator

            $overlap = ApprovalDelegation::query()->where('delegator_id', $delegator->id)
                ->whereDate('start_date', '<=', $data['end_date'])->whereDate('end_date', '>=', $data['start_date'])
                // null = semua jenis → bertabrakan dengan jenis apa pun
                ->when($data['request_type'], fn ($q, $type) => $q->where(fn ($t) => $t->whereNull('request_type')->orWhere('request_type', $type)))
                ->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['start_date' => __('Sudah ada delegasi pada rentang tanggal & jenis pengajuan ini.')]);
            }

            $delegation = ApprovalDelegation::query()->create([...$data, 'delegator_id' => $delegator->id]);
            activity('approval')->performedOn($delegation)->causedBy($delegator)->event('delegation_created')
                ->withProperties($data)->log('delegation_created');

            return $delegation;
        });
    }

    public function delete(ApprovalDelegation $delegation, User $actor): void
    {
        activity('approval')->performedOn($delegation)->causedBy($actor)->event('delegation_deleted')
            ->withProperties($delegation->only(['delegatee_id', 'request_type', 'start_date', 'end_date']))->log('delegation_deleted');
        $delegation->delete();
    }
}
