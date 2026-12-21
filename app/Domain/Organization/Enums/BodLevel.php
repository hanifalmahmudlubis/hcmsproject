<?php

declare(strict_types=1);

namespace App\Domain\Organization\Enums;

/** Jarak level jabatan dari Direksi (docs/03 §1). Non-struktural = null di kolom positions.bod_level. */
enum BodLevel: int
{
    case BOD = 0;
    case BOD_1 = 1;
    case BOD_2 = 2;
    case BOD_3 = 3;
    case BOD_4 = 4;

    public function label(): string
    {
        return $this === self::BOD ? 'BOD' : 'BOD-'.$this->value;
    }
}
