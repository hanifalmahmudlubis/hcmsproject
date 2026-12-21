<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Enums;

/** Siklus run (docs/05 §2). LOCKED/PUBLISHED immutable → koreksi via payroll_adjustments. */
enum PayrollRunStatus: string
{
    case DRAFT = 'DRAFT';
    case CALCULATED = 'CALCULATED';
    case REVIEWED = 'REVIEWED';
    case LOCKED = 'LOCKED';
    case PUBLISHED = 'PUBLISHED';

    public function label(): string
    {
        return __(match ($this) {
            self::DRAFT => 'Draft',
            self::CALCULATED => 'Dihitung',
            self::REVIEWED => 'Direview',
            self::LOCKED => 'Dikunci',
            self::PUBLISHED => 'Dipublikasi',
        });
    }

    public function isImmutable(): bool
    {
        return $this === self::LOCKED || $this === self::PUBLISHED;
    }
}
