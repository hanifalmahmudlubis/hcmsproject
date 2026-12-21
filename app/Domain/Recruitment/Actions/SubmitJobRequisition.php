<?php

declare(strict_types=1);

namespace App\Domain\Recruitment\Actions;

use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Organization\Services\SupervisorResolver;
use App\Domain\Recruitment\Enums\RequisitionStatus as St;
use App\Domain\Recruitment\Models\JobRequisition;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Illuminate\Support\Facades\DB;

/** Ajukan permintaan tenaga kerja (MPP, FR-REC-01): unit pemohon = unit jabatan utamanya (+ turunan); HR bebas. */
class SubmitJobRequisition
{
    public function __construct(private readonly ApprovalService $approvals, private readonly SupervisorResolver $resolver) {}

    /** @param array{org_unit_id: int, position_id: int|null, quantity: int, reason: string|null} $data */
    public function handle(User $user, array $data): JobRequisition
    {
        $this->assertUnitAllowed($user, $data['org_unit_id']);

        return DB::transaction(function () use ($user, $data) {
            $requisition = JobRequisition::query()->create([...$data, 'status' => St::PENDING, 'requested_by' => $user->id]);
            $this->approvals->start($requisition, $user);

            return $requisition;
        });
    }

    /** Edit setelah dikembalikan (RETURNED) lalu ajukan ulang. @param array<string, mixed> $data */
    public function resubmit(JobRequisition $requisition, User $user, array $data): JobRequisition
    {
        $this->assertUnitAllowed($user, $data['org_unit_id'] ?? $requisition->org_unit_id);

        return DB::transaction(function () use ($requisition, $user, $data) {
            $requisition->update($data);
            $this->approvals->resubmit($requisition->approvalRequest, $user);

            return $requisition->refresh();
        });
    }

    private function assertUnitAllowed(User $user, int $unitId): void
    {
        if ($user->can('recruitment.manage')) {
            return;
        }
        $own = $user->employee ? $this->resolver->primaryPosition($user->employee)?->org_unit_id : null;
        $allowed = $own ? [$own] : [];
        for ($level = $allowed; $level; $level = OrgUnit::query()->whereIn('parent_id', $level)->pluck('id')->all()) {
            $allowed = array_unique([...$allowed, ...$level]);
        }
        if (! in_array($unitId, $allowed, true)) {
            throw new DomainError('REQUISITION_UNIT_FORBIDDEN', __('Permintaan hanya boleh untuk unit Anda atau unit di bawahnya.'), 403);
        }
    }
}
