<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Enums;

enum PayrollComponentKind: string
{
    case EARNING = 'EARNING';
    case DEDUCTION = 'DEDUCTION';
    case EMPLOYER = 'EMPLOYER';
}
