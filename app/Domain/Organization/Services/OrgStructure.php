<?php

declare(strict_types=1);

namespace App\Domain\Organization\Services;

use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Models\Grade;
use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Organization\Models\Position;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Bacaan struktur untuk tampilan: pohon unit, pohon jabatan (bagan) dan pemegang jabatan aktif.
 * Hierarki atasan untuk approval tetap lewat SupervisorResolver.
 */
class OrgStructure
{
    /**
     * Akar pohon unit; tiap node berisi relasi `children` dan `parent`.
     *
     * @return Collection<int, OrgUnit>
     */
    public function unitTree(): Collection
    {
        // shortcut: semua unit dimuat ke memori (ratusan baris); ganti CTE rekursif bila ribuan.
        $units = OrgUnit::query()->orderBy('code')->get();
        $byId = $units->keyBy('id');
        $byParent = $units->groupBy(fn (OrgUnit $u) => (int) $u->parent_id);

        $units->each(fn (OrgUnit $u) => $u->setRelation('children', $byParent->get($u->id, collect()))
            ->setRelation('parent', $byId->get((int) $u->parent_id)));

        return $units->filter(fn (OrgUnit $u) => ! $byId->has((int) $u->parent_id))->values();
    }

    /** @return Collection<int, OrgUnit> */
    public function units(): Collection
    {
        return OrgUnit::query()->orderBy('code')->get(['id', 'code', 'name', 'level_name', 'parent_id', 'effective_to']);
    }

    /** @return array{units: Collection<int, OrgUnit>, allPositions: Collection<int, Position>, grades: Collection<int, Grade>} */
    public function positionFormOptions(): array
    {
        return [
            'units' => $this->units(),
            'allPositions' => Position::query()->orderBy('code')->get(['code', 'name']),
            'grades' => Grade::query()->orderBy('code')->get(['code', 'name']),
        ];
    }

    /**
     * Bagan per unit: jabatan di unit yang atasannya di luar unit jadi akar, lalu turun lewat parent_position
     * (termasuk jabatan di unit bawahan). Tiap node berisi `childPositions` dan `holders`.
     *
     * @return Collection<int, Position>
     */
    public function positionTree(OrgUnit $unit): Collection
    {
        // shortcut: semua jabatan dimuat ke memori; cukup untuk ribuan jabatan, ganti CTE rekursif bila jauh lebih besar.
        $positions = $this->withHolders(Position::query()->with('orgUnit')->orderBy('code')->get());
        $byId = $positions->keyBy('id');
        $byParent = $positions->groupBy(fn (Position $p) => (int) $p->parent_position_id);

        $positions->each(fn (Position $p) => $p->setRelation('childPositions', $byParent->get($p->id, collect())));

        return $positions->filter(fn (Position $p) => $p->org_unit_id === $unit->id
            && $byId->get((int) $p->parent_position_id)?->org_unit_id !== $unit->id)->values();
    }

    /** @return LengthAwarePaginator<int, Position> */
    public function paginatePositions(int $perPage, ?string $unitCode = null): LengthAwarePaginator
    {
        $page = Position::query()->with(['orgUnit', 'parentPosition', 'grade'])
            ->when($unitCode, fn ($q) => $q->whereHas('orgUnit', fn ($u) => $u->where('code', $unitCode)))
            ->orderBy('code')->paginate(min(max($perPage, 1), 100))->withQueryString();
        $this->withHolders($page->getCollection());

        return $page;
    }

    /**
     * Isi relasi `holders` (penugasan aktif hari ini milik karyawan aktif; DEFINITIF lebih dulu).
     *
     * @template T of iterable<Position>
     *
     * @param  T  $positions
     * @return T
     */
    public function withHolders(iterable $positions): iterable
    {
        $ids = collect($positions)->map(fn (Position $p) => $p->id)->all();
        $holders = EmployeeAssignment::query()
            ->whereIn('position_id', $ids)
            ->activeOn(now(config('hcms.display_timezone'))->toDateString())
            ->whereHas('employee', fn ($q) => $q->where('status', EmployeeStatus::ACTIVE))
            ->with('employee:id,public_id,full_name')
            ->orderByRaw("CASE type WHEN 'DEFINITIF' THEN 0 WHEN 'PLT' THEN 1 ELSE 2 END")
            ->get()
            ->groupBy('position_id');

        foreach ($positions as $position) {
            $position->setRelation('holders', $holders->get($position->id, collect()));
        }

        return $positions;
    }
}
