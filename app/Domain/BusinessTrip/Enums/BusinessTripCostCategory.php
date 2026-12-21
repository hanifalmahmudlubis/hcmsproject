<?php

declare(strict_types=1);

namespace App\Domain\BusinessTrip\Enums;

enum BusinessTripCostCategory: string
{
    case PER_DIEM = 'PER_DIEM';
    case TRANSPORT = 'TRANSPORT';
    case ACCOMMODATION = 'ACCOMMODATION';
    case OTHER = 'OTHER';
}
