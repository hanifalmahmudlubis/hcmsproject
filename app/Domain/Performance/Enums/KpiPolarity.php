<?php

declare(strict_types=1);

namespace App\Domain\Performance\Enums;

enum KpiPolarity: string
{
    case HIGHER_BETTER = 'HIGHER_BETTER';
    case LOWER_BETTER = 'LOWER_BETTER';
}
