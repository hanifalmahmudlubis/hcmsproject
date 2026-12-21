<?php

declare(strict_types=1);

namespace App\Domain\Overtime\Enums;

/** Status pengajuan mengikuti state machine approval (docs/04 §3). */
enum OvertimeRequestStatus: string
{
    case DRAFT = 'DRAFT';
    case PENDING = 'PENDING';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';
    case RETURNED = 'RETURNED';
    case CANCELLED = 'CANCELLED';
    case CANCEL_PENDING = 'CANCEL_PENDING';
}
