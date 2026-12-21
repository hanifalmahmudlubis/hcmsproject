<?php

declare(strict_types=1);

namespace App\Domain\Training\Enums;

enum ParticipantStatus: string
{
    case PENDING = 'PENDING';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';
    case ATTENDED = 'ATTENDED';
    case COMPLETED = 'COMPLETED';
    case CANCELLED = 'CANCELLED';
    // Dicerminkan dari approval (ApprovalService::mirror).
    case RETURNED = 'RETURNED';
    case CANCEL_PENDING = 'CANCEL_PENDING';
}
