<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Approval\Actions\ApprovalQueries;
use App\Domain\Approval\Enums\ApprovalActionType;
use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Domain\Approval\Services\ApprovalService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Approval\ApprovalActionRequest;
use App\Http\Resources\Approval\ApprovalRequestResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Inbox & aksi approval (docs/08 §3 Approval). Bukan partisipan → 404; status/step berubah → 409 (ApprovalService). */
class ApprovalController extends Controller
{
    public function __construct(private readonly ApprovalQueries $queries, private readonly ApprovalService $service) {}

    public function inbox(Request $request): AnonymousResourceCollection
    {
        $type = ApprovalRequestType::tryFrom($request->string('type')->upper()->toString());

        return ApprovalRequestResource::collection($this->queries->inbox($request->user(), $type, $request->integer('per_page', 20)));
    }

    public function show(Request $request, string $approvalRequest): ApprovalRequestResource
    {
        return ApprovalRequestResource::make($this->queries->findVisible($request->user(), $approvalRequest));
    }

    public function approve(ApprovalActionRequest $request, string $approvalRequest): ApprovalRequestResource
    {
        return $this->act($request, $approvalRequest, ApprovalActionType::APPROVE);
    }

    public function reject(ApprovalActionRequest $request, string $approvalRequest): ApprovalRequestResource
    {
        return $this->act($request, $approvalRequest, ApprovalActionType::REJECT);
    }

    public function return(ApprovalActionRequest $request, string $approvalRequest): ApprovalRequestResource
    {
        return $this->act($request, $approvalRequest, ApprovalActionType::RETURN);
    }

    public function resubmit(Request $request, string $approvalRequest): ApprovalRequestResource
    {
        $model = $this->queries->findVisible($request->user(), $approvalRequest);
        $this->service->resubmit($model, $request->user());

        return ApprovalRequestResource::make($this->queries->findVisible($request->user(), $approvalRequest));
    }

    public function cancel(ApprovalActionRequest $request, string $approvalRequest): ApprovalRequestResource
    {
        $model = $this->queries->findVisible($request->user(), $approvalRequest);
        $this->service->cancel($model, $request->user(), $request->note());

        return ApprovalRequestResource::make($this->queries->findVisible($request->user(), $approvalRequest));
    }

    private function act(ApprovalActionRequest $request, string $id, ApprovalActionType $action): ApprovalRequestResource
    {
        $model = $this->queries->findVisible($request->user(), $id);
        $this->service->act($model, $request->user(), $action, $request->note(), $request->step());

        return ApprovalRequestResource::make($this->queries->findVisible($request->user(), $id));
    }
}
