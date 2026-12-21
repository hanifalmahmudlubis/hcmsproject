<?php

declare(strict_types=1);

namespace App\Domain\Recruitment\Enums;

enum ApplicationStatus: string
{
    case ACTIVE = 'ACTIVE';
    case HIRED = 'HIRED';
    case REJECTED = 'REJECTED';
    case WITHDRAWN = 'WITHDRAWN';
}
