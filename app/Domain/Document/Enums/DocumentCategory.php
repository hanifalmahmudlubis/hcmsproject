<?php

declare(strict_types=1);

namespace App\Domain\Document\Enums;

enum DocumentCategory: string
{
    case CONTRACT = 'CONTRACT';
    case SK = 'SK';
    case CERTIFICATE = 'CERTIFICATE';
    case DIPLOMA = 'DIPLOMA';
    case KTP = 'KTP';
    case OTHER = 'OTHER';

    public function label(): string
    {
        return __(match ($this) {
            self::CONTRACT => 'Kontrak',
            self::SK => 'SK',
            self::CERTIFICATE => 'Sertifikat',
            self::DIPLOMA => 'Ijazah',
            self::KTP => 'KTP',
            self::OTHER => 'Lainnya',
        });
    }
}
