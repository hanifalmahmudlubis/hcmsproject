<?php

declare(strict_types=1);

namespace App\Domain\Organization\Actions;

use App\Domain\Organization\Models\Grade;
use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Organization\Models\Position;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Buat/ubah jabatan (FR-ORG-02/03). Relasi dikirim sebagai kode, bukan id. */
class SavePosition
{
    /** @param  array<string, mixed>  $data  sudah tervalidasi */
    public function handle(Position $position, array $data, User $by): Position
    {
        if (array_key_exists('org_unit_code', $data)) {
            $data['org_unit_id'] = OrgUnit::query()->where('code', $data['org_unit_code'])->value('id');
        }
        if (array_key_exists('grade_code', $data)) {
            $data['grade_id'] = $data['grade_code'] === null ? null : Grade::query()->where('code', $data['grade_code'])->value('id');
        }
        if (array_key_exists('parent_position_code', $data)) {
            $parentId = $data['parent_position_code'] === null ? null
                : Position::query()->where('code', $data['parent_position_code'])->value('id');

            if ($position->exists && $this->createsCycle($position->id, $parentId)) {
                throw ValidationException::withMessages(['parent_position_code' => __('Jabatan atasan tidak boleh jabatan itu sendiri atau bawahannya.')]);
            }
            $data['parent_position_id'] = $parentId;
        }

        if (! $position->exists) {
            $level = $data['bod_level'] ?? null;
            $data['is_structural'] ??= $level !== null;
            // docs/03 §5: BOD s/d BOD-3 default tidak dapat upah lembur.
            $data['overtime_eligible'] ??= $level === null || $level > (int) config('hcms.overtime.ineligible_max_bod_level', 3);
        }

        $event = $position->exists ? 'updated' : 'created';

        // Simpan + audit log atomik.
        DB::transaction(function () use ($position, $data, $by, $event) {
            $position->fill(Arr::except($data, ['org_unit_code', 'grade_code', 'parent_position_code']))->save();

            activity()->performedOn($position)->causedBy($by)->event($event)
                ->withProperties(['changes' => $position->getChanges() ?: $position->getAttributes()])->log("position.$event");
        });

        return $position;
    }

    private function createsCycle(int $selfId, ?int $parentId): bool
    {
        $seen = [];
        while ($parentId !== null && ! isset($seen[$parentId])) {
            if ($parentId === $selfId) {
                return true;
            }
            $seen[$parentId] = true;
            $parentId = Position::withTrashed()->whereKey($parentId)->value('parent_position_id');
        }

        return false;
    }
}
