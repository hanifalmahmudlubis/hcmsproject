<?php

declare(strict_types=1);

namespace App\Domain\Performance\Enums;

enum PerformanceCategory: string
{
    case ISTIMEWA = 'ISTIMEWA';
    case BAIK = 'BAIK';
    case CUKUP = 'CUKUP';
    case KURANG = 'KURANG';
}
