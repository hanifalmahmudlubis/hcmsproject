<?php

declare(strict_types=1);

namespace App\Domain\Employee\Enums;

enum Gender: string
{
    case MALE = 'M';
    case FEMALE = 'F';
}
