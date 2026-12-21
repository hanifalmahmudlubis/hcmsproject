<?php

declare(strict_types=1);

namespace App\Domain\BusinessTrip\Policies;

use App\Domain\BusinessTrip\Enums\BusinessTripStatus;
use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Domain\Employee\Models\Employee;
use App\Models\User;

/**
 * Lihat: pemohon, peserta, atasan dalam scope (Employee::visibleTo) atau pemegang business_trip.manage (finance/laporan).
 * Ubah/ajukan/realisasi/batal: hanya pemohon (status dijaga di Action → 409).
 */
class BusinessTripPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->employee !== null || $user->can('business_trip.view');
    }

    public function view(User $user, BusinessTrip $trip): bool
    {
        if ($trip->status === BusinessTripStatus::DRAFT) {
            return $this->isRequester($user, $trip); // draft privat milik pemohon
        }

        return $this->isRequester($user, $trip)
            || ($user->employee !== null && $trip->participants()->whereKey($user->employee->id)->exists())
            || $user->can('business_trip.manage')
            || Employee::query()->visibleTo($user)->whereKey($trip->requester_id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->employee !== null;
    }

    public function update(User $user, BusinessTrip $trip): bool
    {
        return $this->isRequester($user, $trip);
    }

    public function submit(User $user, BusinessTrip $trip): bool
    {
        return $this->isRequester($user, $trip);
    }

    public function realize(User $user, BusinessTrip $trip): bool
    {
        return $this->isRequester($user, $trip);
    }

    public function cancel(User $user, BusinessTrip $trip): bool
    {
        return $this->isRequester($user, $trip);
    }

    private function isRequester(User $user, BusinessTrip $trip): bool
    {
        return $user->employee !== null && $user->employee->id === $trip->requester_id;
    }
}
