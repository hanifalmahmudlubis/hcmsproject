<?php

declare(strict_types=1);

namespace App\Domain\BusinessTrip\Enums;

enum BusinessTripStatus: string
{
    case DRAFT = 'DRAFT';
    case PENDING = 'PENDING';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';
    case RETURNED = 'RETURNED';
    case CANCELLED = 'CANCELLED';
    case CANCEL_PENDING = 'CANCEL_PENDING';
    case COMPLETED = 'COMPLETED';
}
