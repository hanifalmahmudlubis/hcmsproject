<?php

declare(strict_types=1);

namespace App\Domain\Recruitment\Enums;

enum RequisitionStatus: string
{
    case DRAFT = 'DRAFT';
    case PENDING = 'PENDING';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';
    case CLOSED = 'CLOSED';
    // Dicerminkan dari approval (ApprovalService::mirror).
    case RETURNED = 'RETURNED';
    case CANCELLED = 'CANCELLED';
    case CANCEL_PENDING = 'CANCEL_PENDING';
}
