<?php

declare(strict_types=1);

namespace App\Domain\Organization\Actions;

use App\Domain\Organization\Models\OrgUnit;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Buat/ubah unit organisasi (FR-ORG-01). Tanpa hard delete: nonaktif lewat effective_to. */
class SaveOrgUnit
{
    /** @param  array<string, mixed>  $data  sudah tervalidasi; parent_code menggantikan parent_id */
    public function handle(OrgUnit $unit, array $data, User $by): OrgUnit
    {
        if (array_key_exists('parent_code', $data)) {
            $parentId = $data['parent_code'] === null ? null
                : OrgUnit::query()->where('code', $data['parent_code'])->value('id');

            if ($unit->exists && $this->createsCycle($unit->id, $parentId)) {
                throw ValidationException::withMessages(['parent_code' => __('Unit induk tidak boleh unit itu sendiri atau turunannya.')]);
            }
            $data['parent_id'] = $parentId;
        }

        $event = $unit->exists ? 'updated' : 'created';

        // Simpan + audit log atomik.
        DB::transaction(function () use ($unit, $data, $by, $event) {
            $unit->fill(Arr::except($data, 'parent_code'))->save();

            activity()->performedOn($unit)->causedBy($by)->event($event)
                ->withProperties(['changes' => $unit->getChanges() ?: $unit->getAttributes()])->log("org_unit.$event");
        });

        return $unit;
    }

    private function createsCycle(int $selfId, ?int $parentId): bool
    {
        $seen = [];
        while ($parentId !== null && ! isset($seen[$parentId])) {
            if ($parentId === $selfId) {
                return true;
            }
            $seen[$parentId] = true;
            $parentId = OrgUnit::withTrashed()->whereKey($parentId)->value('parent_id');
        }

        return false;
    }
}
