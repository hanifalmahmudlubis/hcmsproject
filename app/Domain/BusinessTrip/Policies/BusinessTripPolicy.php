<?php

declare(strict_types=1);

namespace App\Domain\BusinessTrip\Policies;

use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Models\User;

/**
 * Kerangka Tahap 1 — default deny: method yang tidak didefinisikan = ditolak.
 */
class BusinessTripPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('business_trip.view');
    }

    public function view(User $user, BusinessTrip $businessTrip): bool
    {
        return $user->can('business_trip.view');
    }
}
