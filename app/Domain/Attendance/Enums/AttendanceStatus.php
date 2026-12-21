<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Enums;

/** Status harian (FR-ATT-06). */
enum AttendanceStatus: string
{
    case HADIR = 'HADIR';
    case TELAT = 'TELAT';
    case PULANG_CEPAT = 'PULANG_CEPAT';
    case ALPHA = 'ALPHA';
    case CUTI = 'CUTI';
    case IZIN = 'IZIN';
    case SAKIT = 'SAKIT';
    case DINAS = 'DINAS';
    case LIBUR = 'LIBUR';

    public function label(): string
    {
        return match ($this) {
            self::HADIR => __('Hadir'),
            self::TELAT => __('Telat'),
            self::PULANG_CEPAT => __('Pulang Cepat'),
            self::ALPHA => __('Alpha'),
            self::CUTI => __('Cuti'),
            self::IZIN => __('Izin'),
            self::SAKIT => __('Sakit'),
            self::DINAS => __('Dinas'),
            self::LIBUR => __('Libur'),
        };
    }
}
