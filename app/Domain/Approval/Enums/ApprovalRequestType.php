<?php

declare(strict_types=1);

namespace App\Domain\Approval\Enums;

enum ApprovalRequestType: string
{
    case LEAVE = 'LEAVE';
    case PERMISSION = 'PERMISSION';
    case OVERTIME = 'OVERTIME';
    case BUSINESS_TRIP = 'BUSINESS_TRIP';
    case ATTENDANCE_CORRECTION = 'ATTENDANCE_CORRECTION';
    case TRAINING = 'TRAINING';
    case MPP = 'MPP';
}
