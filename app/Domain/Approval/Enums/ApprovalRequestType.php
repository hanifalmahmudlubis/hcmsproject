<?php

declare(strict_types=1);

namespace App\Domain\Approval\Enums;

enum ApprovalRequestType: string
{
    case LEAVE = 'LEAVE';
    case PERMISSION = 'PERMISSION';
    case OVERTIME = 'OVERTIME';
    case BUSINESS_TRIP = 'BUSINESS_TRIP';
    case ATTENDANCE_CORRECTION = 'ATTENDANCE_CORRECTION';
    case TRAINING = 'TRAINING';
    case MPP = 'MPP';

    public function label(): string
    {
        return match ($this) {
            self::LEAVE => __('Cuti'),
            self::PERMISSION => __('Izin'),
            self::OVERTIME => __('Lembur'),
            self::BUSINESS_TRIP => __('Perjalanan Dinas'),
            self::ATTENDANCE_CORRECTION => __('Koreksi Absen'),
            self::TRAINING => __('Pelatihan'),
            self::MPP => __('Permintaan Karyawan'),
        };
    }
}
