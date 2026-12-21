<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Enums;

enum PayrollRunType: string
{
    case REGULAR = 'REGULAR';
    case THR = 'THR';
    case OFFCYCLE = 'OFFCYCLE';
}
