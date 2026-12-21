<?php

declare(strict_types=1);

namespace App\Domain\Approval\Enums;

enum ApproverType: string
{
    case DIRECT_SUPERIOR = 'DIRECT_SUPERIOR';
    case SUPERIOR_AT_LEVEL = 'SUPERIOR_AT_LEVEL';
    case ROLE = 'ROLE';
    case USER = 'USER';
}
