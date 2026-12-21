<?php

declare(strict_types=1);

namespace App\Domain\Employee\Enums;

enum EmploymentType: string
{
    case PERMANENT = 'PERMANENT';
    case CONTRACT = 'CONTRACT';
    case OUTSOURCE = 'OUTSOURCE';
    case INTERN = 'INTERN';
}
