<?php

declare(strict_types=1);

namespace App\Domain\Employee\Enums;

enum EducationLevel: string
{
    case SD = 'SD';
    case SMP = 'SMP';
    case SMA = 'SMA';
    case DIPLOMA = 'D3';
    case S1 = 'S1';
}
