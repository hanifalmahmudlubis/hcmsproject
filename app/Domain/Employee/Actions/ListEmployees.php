<?php

declare(strict_types=1);

namespace App\Domain\Employee\Actions;

use App\Domain\Employee\Models\Employee;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daftar karyawan dalam scope user (FR-EMP-09, docs/09 §3). Filter unit/level memakai jabatan aktif hari ini.
 */
class ListEmployees
{
    /**
     * @param  array{search?: ?string, org_unit?: ?string, bod_level?: int|string|null, status?: ?string}  $filters
     * @return LengthAwarePaginator<int, Employee>
     */
    public function handle(User $user, array $filters = [], int $perPage = 20, bool $excludeSelf = false): LengthAwarePaginator
    {
        $today = self::today();
        $search = trim((string) ($filters['search'] ?? ''));
        $unit = $filters['org_unit'] ?? null;
        $level = $filters['bod_level'] ?? null;
        $activePosition = fn (Builder $q, callable $positionFilter) => $q->whereHas('assignments',
            fn (Builder $a) => $a->activeOn($today)->whereHas('position', $positionFilter));

        return Employee::query()
            ->visibleTo($user)
            ->when($excludeSelf, fn (Builder $q) => $q->where(fn (Builder $w) => $w->whereNull('user_id')->orWhere('user_id', '!=', $user->id)))
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('full_name', 'ilike', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('employee_number', 'ilike', addcslashes($search, '%_\\').'%')
                // NIK KTP terenkripsi: hanya cocok persis lewat hash (FR-EMP-09).
                ->when(preg_match('/^\d{16}$/', $search) === 1, fn (Builder $w) => $w->orWhere('nik_ktp_hash', Employee::hashNik($search)))))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($unit, fn (Builder $q) => $activePosition($q, fn (Builder $p) => $p->whereHas('orgUnit', fn (Builder $u) => $u->where('code', $unit))))
            ->when($level !== null && $level !== '', fn (Builder $q) => $activePosition($q, fn (Builder $p) => $p->where('bod_level', (int) $level)))
            ->with(self::currentAssignment())
            ->orderBy('full_name')
            ->paginate(min(max($perPage, 1), 100))
            ->withQueryString();
    }

    /**
     * Eager load jabatan aktif hari ini (urutan sama dengan SupervisorResolver::primaryPosition).
     *
     * @return array<string, \Closure>
     */
    public static function currentAssignment(): array
    {
        return ['assignments' => fn ($q) => $q->activeOn(self::today())
            ->orderByDesc('is_primary')
            ->orderByRaw("CASE type WHEN 'DEFINITIF' THEN 0 ELSE 1 END")
            ->orderByDesc('effective_from')
            ->with('position.orgUnit')];
    }

    public static function today(): string
    {
        return now(config('hcms.display_timezone'))->toDateString();
    }
}
