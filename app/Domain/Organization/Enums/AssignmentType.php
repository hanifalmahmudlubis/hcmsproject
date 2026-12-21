<?php

declare(strict_types=1);

namespace App\Domain\Organization\Enums;

enum AssignmentType: string
{
    case DEFINITIF = 'DEFINITIF';
    case PLT = 'PLT';
    case PJS = 'PJS';
}
