<?php

declare(strict_types=1);

namespace App\Domain\Approval\Enums;

enum ApprovalStatus: string
{
    case PENDING = 'PENDING';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';
    case RETURNED = 'RETURNED';
    case CANCELLED = 'CANCELLED';
    case CANCEL_PENDING = 'CANCEL_PENDING';
}
