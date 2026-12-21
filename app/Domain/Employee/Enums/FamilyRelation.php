<?php

declare(strict_types=1);

namespace App\Domain\Employee\Enums;

enum FamilyRelation: string
{
    case SPOUSE = 'SPOUSE';
    case CHILD = 'CHILD';
}
