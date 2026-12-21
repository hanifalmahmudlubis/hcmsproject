<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Approval\Actions\ApprovalQueries;
use App\Domain\Approval\Actions\SaveDelegation;
use App\Domain\Approval\Models\ApprovalDelegation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Approval\DelegationRequest;
use App\Http\Resources\Approval\DelegationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ApprovalDelegationController extends Controller
{
    public function index(Request $request, ApprovalQueries $queries): AnonymousResourceCollection
    {
        return DelegationResource::collection($queries->delegations($request->user(), $request->integer('per_page', 20)));
    }

    public function store(DelegationRequest $request, SaveDelegation $save): JsonResponse
    {
        $delegation = $save->create($request->user(), $request->delegationData())->load(['delegator', 'delegatee']);

        return DelegationResource::make($delegation)->response()->setStatusCode(201);
    }

    public function destroy(Request $request, ApprovalDelegation $delegation, SaveDelegation $save): Response
    {
        abort_unless($request->user()->can('view', $delegation), 404);
        Gate::authorize('delete', $delegation);
        $save->delete($delegation, $request->user());

        return response()->noContent();
    }
}
