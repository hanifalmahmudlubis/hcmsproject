<?php

declare(strict_types=1);

namespace App\Domain\Performance\Enums;

enum PerformanceReviewStatus: string
{
    case TARGET_SETTING = 'TARGET_SETTING';
    case SELF_ASSESSMENT = 'SELF_ASSESSMENT';
    case MANAGER_ASSESSMENT = 'MANAGER_ASSESSMENT';
    case CALIBRATION = 'CALIBRATION';
    case FINAL = 'FINAL';
}
