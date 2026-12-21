<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Enums;

/** Hasil geofence (FR-ATT-02/03). LOW_ACCURACY = akurasi GPS buruk, ditandai (rules/attendance.md). */
enum LocationStatus: string
{
    case INSIDE_AREA = 'INSIDE_AREA';
    case OUTSIDE_AREA = 'OUTSIDE_AREA';
    case LOW_ACCURACY = 'LOW_ACCURACY';

    public function label(): string
    {
        return match ($this) {
            self::INSIDE_AREA => __('Di dalam area'),
            self::OUTSIDE_AREA => __('Di luar area'),
            self::LOW_ACCURACY => __('GPS kurang akurat'),
        };
    }
}
