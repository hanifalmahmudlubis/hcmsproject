<?php

declare(strict_types=1);

namespace App\Domain\Performance\Enums;

enum PerformancePeriodStatus: string
{
    case DRAFT = 'DRAFT';
    case OPEN = 'OPEN';
    case CLOSED = 'CLOSED';
}
