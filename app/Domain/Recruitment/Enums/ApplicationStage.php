<?php

declare(strict_types=1);

namespace App\Domain\Recruitment\Enums;

enum ApplicationStage: string
{
    case SCREENING = 'SCREENING';
    case TEST = 'TEST';
    case INTERVIEW = 'INTERVIEW';
    case MEDICAL = 'MEDICAL';
    case OFFERING = 'OFFERING';
}
