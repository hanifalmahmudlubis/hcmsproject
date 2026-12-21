<?php

declare(strict_types=1);

namespace App\Domain\Permission\Enums;

/** Jenis izin (FR-PRM-01). */
enum PermissionType: string
{
    case TEMPORARY_LEAVE = 'TEMPORARY_LEAVE';
    case PERSONAL = 'PERSONAL';
    case OFFICIAL = 'OFFICIAL';

    public function label(): string
    {
        return match ($this) {
            self::TEMPORARY_LEAVE => __('Keluar Kantor Sementara'),
            self::PERSONAL => __('Keperluan Pribadi'),
            self::OFFICIAL => __('Keperluan Dinas'),
        };
    }
}
