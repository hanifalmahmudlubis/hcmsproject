<?php

declare(strict_types=1);

namespace App\Domain\Employee\Enums;

enum EmployeeStatus: string
{
    case ACTIVE = 'ACTIVE';
    case INACTIVE = 'INACTIVE';
    case TERMINATED = 'TERMINATED';
}
