<?php

declare(strict_types=1);

namespace App\Domain\Training\Enums;

enum TrainingType: string
{
    case INTERNAL = 'INTERNAL';
    case EXTERNAL = 'EXTERNAL';
}
