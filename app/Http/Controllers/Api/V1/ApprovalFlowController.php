<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Approval\Actions\ApprovalQueries;
use App\Domain\Approval\Actions\SaveApprovalFlow;
use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Approval\ApprovalFlowRequest;
use App\Http\Resources\Approval\ApprovalFlowResource;

/** Konfigurasi flow per jenis pengajuan. Otorisasi: can:approval.flow.manage di route. */
class ApprovalFlowController extends Controller
{
    public function __construct(private readonly ApprovalQueries $queries) {}

    public function show(string $type): ApprovalFlowResource
    {
        $flow = $this->queries->flow(ApprovalRequestType::tryFrom($type) ?? abort(404));

        return new ApprovalFlowResource($flow, $this->queries->userPublicIds($flow));
    }

    public function update(ApprovalFlowRequest $request, string $type, SaveApprovalFlow $save): ApprovalFlowResource
    {
        $flow = $save->handle($this->queries->flow(ApprovalRequestType::tryFrom($type) ?? abort(404)), $request->validated(), $request->user());

        return new ApprovalFlowResource($flow, $this->queries->userPublicIds($flow));
    }
}
