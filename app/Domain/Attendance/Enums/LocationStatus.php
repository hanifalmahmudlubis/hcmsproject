<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Enums;

/** Hasil geofence (FR-ATT-02/03). LOW_ACCURACY = akurasi GPS buruk, ditandai (rules/attendance.md). */
enum LocationStatus: string
{
    case INSIDE_AREA = 'INSIDE_AREA';
    case OUTSIDE_AREA = 'OUTSIDE_AREA';
    case LOW_ACCURACY = 'LOW_ACCURACY';
}
