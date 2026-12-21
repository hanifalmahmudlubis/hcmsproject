<?php

declare(strict_types=1);

namespace App\Domain\BusinessTrip\Actions;

use App\Domain\Approval\Services\ApprovalService;
use App\Domain\BusinessTrip\Enums\BusinessTripStatus as St;
use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Models\User;
use App\Support\Exceptions\DomainError;

/** Batal oleh pemohon: DRAFT langsung; selebihnya lewat ApprovalService (APPROVED → CANCEL_PENDING). COMPLETED tidak dapat dibatalkan. */
class CancelBusinessTrip
{
    public function __construct(private readonly ApprovalService $approvals) {}

    public function handle(BusinessTrip $trip, User $actor, ?string $note = null): BusinessTrip
    {
        if ($trip->status === St::DRAFT) {
            $trip->update(['status' => St::CANCELLED]);
        } elseif (in_array($trip->status, [St::PENDING, St::RETURNED, St::APPROVED], true)) {
            $this->approvals->cancel($trip->approvalRequest, $actor, $note);
        } else {
            throw DomainError::conflict('BUSINESS_TRIP_NOT_CANCELLABLE', __('Dinas ini tidak dapat dibatalkan pada status saat ini.'));
        }

        return $trip->refresh();
    }
}
