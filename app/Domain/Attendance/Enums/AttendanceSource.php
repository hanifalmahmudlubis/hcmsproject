<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Enums;

enum AttendanceSource: string
{
    case WEB = 'WEB';
    case API = 'API';
    case MACHINE = 'MACHINE';
}
