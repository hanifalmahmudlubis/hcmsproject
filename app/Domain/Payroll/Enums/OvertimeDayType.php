<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Enums;

enum OvertimeDayType: string
{
    case WORKDAY = 'WORKDAY';
    case REST_DAY = 'REST_DAY';
}
