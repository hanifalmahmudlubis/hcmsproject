<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Enums;

enum HolidayType: string
{
    case NATIONAL = 'NATIONAL';
    case COLLECTIVE_LEAVE = 'COLLECTIVE_LEAVE';
    case COMPANY = 'COMPANY';

    public function label(): string
    {
        return match ($this) {
            self::NATIONAL => __('Libur Nasional'),
            self::COLLECTIVE_LEAVE => __('Cuti Bersama'),
            self::COMPANY => __('Libur Perusahaan'),
        };
    }
}
