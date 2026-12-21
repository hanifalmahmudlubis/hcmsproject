<?php

declare(strict_types=1);

namespace App\Domain\BusinessTrip\Actions;

use App\Domain\BusinessTrip\Enums\BusinessTripCostCategory as Cat;
use App\Domain\BusinessTrip\Enums\BusinessTripStatus as St;
use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Domain\BusinessTrip\Services\BusinessTripGuard;
use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Models\Employee;
use App\Domain\Organization\Services\SupervisorResolver;
use App\Support\Exceptions\DomainError;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Buat/ubah dinas berstatus DRAFT atau RETURNED (FR-BT-01/02). Uang harian dihitung otomatis:
 * Σ peserta (tarif zona × level jabatan utama) × hari kalender. Peserta = pemohon + karyawan aktif lain (maks 20).
 */
class SaveBusinessTrip
{
    public const MAX_PARTICIPANTS = 20;

    public function __construct(private readonly BusinessTripGuard $guard) {}

    /**
     * @param  array{destination: string, is_overseas: bool, purpose: string, depart_date: string, return_date: string, participants?: list<string>, costs?: array<string, int>, advance_amount?: int}  $data
     */
    public function handle(Employee $requester, array $data, ?BusinessTrip $trip = null): BusinessTrip
    {
        $fail = fn (string $code, string $msg, string $field) => new DomainError($code, $msg, 422, [$field => [$msg]]);
        $from = CarbonImmutable::parse($data['depart_date']);
        $to = CarbonImmutable::parse($data['return_date']);
        if ($to->lessThan($from)) {
            throw $fail('BUSINESS_TRIP_DATES', __('Tanggal pulang tidak boleh sebelum tanggal berangkat.'), 'return_date');
        }
        $days = (int) $from->diffInDays($to) + 1;

        $listed = $data['participants'] ?? [];
        $ids = array_values(array_diff($listed, [$requester->public_id]));
        // Peserta dibatasi ke tim atasan langsung (yang menyetujui) atau scope pemohon, agar tidak bisa memblokir cuti orang di luar tim.
        $scopes = array_filter([$requester->user, app(SupervisorResolver::class)->atasanLangsung($requester)?->user]);
        $others = $scopes
            ? Employee::query()->whereIn('public_id', $ids)->where('status', EmployeeStatus::ACTIVE)
                ->where(fn ($q) => collect($scopes)->each(fn ($u) => $q->orWhereIn('id', Employee::query()->visibleTo($u)->select('employees.id'))))->get()
            : collect();
        if (count(array_unique($listed)) !== count($listed) || $others->count() !== count($ids) || $others->count() + 1 > self::MAX_PARTICIPANTS) {
            throw $fail('BUSINESS_TRIP_PARTICIPANTS', __('Peserta tidak valid (harus karyawan aktif, tanpa duplikat, maks :n termasuk pemohon).', ['n' => self::MAX_PARTICIPANTS]), 'participants');
        }
        $people = $others->prepend($requester)->values();
        $overseas = (bool) $data['is_overseas'];

        $costs = [Cat::PER_DIEM->value => $people->sum(fn (Employee $e) => $this->guard->perDiem($e, $overseas, $data['depart_date'])) * $days];
        foreach ([Cat::TRANSPORT, Cat::ACCOMMODATION, Cat::OTHER] as $cat) {
            $costs[$cat->value] = (int) ($data['costs'][$cat->value] ?? 0);
        }
        $budget = array_sum($costs);
        $advance = (int) ($data['advance_amount'] ?? 0);
        if ($advance > $budget) {
            throw $fail('BUSINESS_TRIP_ADVANCE', __('Uang muka tidak boleh melebihi total anggaran.'), 'advance_amount');
        }

        return DB::transaction(function () use ($requester, $data, $trip, $people, $costs, $budget, $advance) {
            Employee::query()->whereIn('id', $people->pluck('id'))->orderBy('id')->lockForUpdate()->get(); // serialisasi cek bentrok
            if ($trip && ! in_array($trip->refresh()->status, [St::DRAFT, St::RETURNED], true)) {
                throw DomainError::conflict('BUSINESS_TRIP_NOT_EDITABLE', __('Dinas hanya dapat diubah saat draft atau dikembalikan.'));
            }
            $this->guard->assertFree($people->pluck('id')->all(), $data['depart_date'], $data['return_date'], $trip?->id);

            $trip ??= new BusinessTrip(['requester_id' => $requester->id, 'status' => St::DRAFT]);
            $trip->fill([
                'destination' => $data['destination'], 'is_overseas' => (bool) $data['is_overseas'], 'purpose' => $data['purpose'],
                'depart_date' => $data['depart_date'], 'return_date' => $data['return_date'],
                'total_budget' => $budget, 'advance_amount' => $advance,
            ])->save();
            $trip->participants()->sync($people->pluck('id')->all());
            foreach ($costs as $category => $planned) {
                $trip->costs()->updateOrCreate(['category' => $category], ['planned_amount' => $planned]);
            }

            return $trip;
        });
    }
}
