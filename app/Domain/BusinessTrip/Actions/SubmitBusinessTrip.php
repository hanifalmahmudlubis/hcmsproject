<?php

declare(strict_types=1);

namespace App\Domain\BusinessTrip\Actions;

use App\Domain\Approval\Services\ApprovalService;
use App\Domain\BusinessTrip\Enums\BusinessTripStatus as St;
use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Domain\BusinessTrip\Services\BusinessTripGuard;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Ajukan dinas: DRAFT → PENDING (flow dimulai) atau RETURNED → PENDING (resubmit). */
class SubmitBusinessTrip
{
    public function __construct(private readonly ApprovalService $approvals, private readonly BusinessTripGuard $guard) {}

    public function handle(BusinessTrip $trip, User $actor): BusinessTrip
    {
        return DB::transaction(function () use ($trip, $actor) {
            $trip = BusinessTrip::query()->whereKey($trip->id)->lockForUpdate()->firstOrFail();
            if (! in_array($trip->status, [St::DRAFT, St::RETURNED], true)) {
                throw DomainError::conflict('BUSINESS_TRIP_NOT_SUBMITTABLE', __('Dinas ini tidak dapat diajukan pada status saat ini.'));
            }
            if ($trip->depart_date->lessThan(CarbonImmutable::today(config('hcms.display_timezone')))) {
                throw new DomainError('BUSINESS_TRIP_DATE_PAST', __('Dinas diajukan sebelum berangkat (tanggal berangkat tidak boleh di masa lalu).'), 422,
                    ['depart_date' => [__('Tanggal berangkat tidak boleh di masa lalu.')]]);
            }
            // Bentrok dicek ulang: cuti/dinas lain bisa muncul sejak draft disimpan.
            $this->guard->assertFree($trip->participants()->pluck('employees.id')->all(), $trip->depart_date->toDateString(), $trip->return_date->toDateString(), $trip->id);

            $trip->status === St::DRAFT
                ? $this->approvals->start($trip, $actor)
                : $this->approvals->resubmit($trip->approvalRequest, $actor);

            return $trip->refresh();
        });
    }
}
