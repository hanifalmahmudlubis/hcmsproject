<?php

declare(strict_types=1);

namespace App\Domain\Approval\Enums;

enum ApprovalActionType: string
{
    case SUBMIT = 'SUBMIT';
    case APPROVE = 'APPROVE';
    case REJECT = 'REJECT';
    case RETURN = 'RETURN';
    case RESUBMIT = 'RESUBMIT';
    case CANCEL = 'CANCEL';
    case ESCALATED = 'ESCALATED';
}
