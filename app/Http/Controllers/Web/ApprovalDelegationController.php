<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Approval\Actions\ApprovalQueries;
use App\Domain\Approval\Actions\SaveDelegation;
use App\Domain\Approval\Models\ApprovalDelegation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Approval\DelegationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ApprovalDelegationController extends Controller
{
    public function index(Request $request, ApprovalQueries $queries): View
    {
        $search = $request->string('q')->trim()->toString();

        return view('approvals.delegations', [
            'delegations' => $queries->delegations($request->user()),
            'search' => $search,
            'candidates' => mb_strlen($search) >= 2 ? $queries->delegateCandidates($request->user(), $search) : collect(),
        ]);
    }

    public function store(DelegationRequest $request, SaveDelegation $save): RedirectResponse
    {
        $save->create($request->user(), $request->delegationData());

        return to_route('approval-delegations.index')->with('status', __('Delegasi dibuat.'));
    }

    public function destroy(Request $request, ApprovalDelegation $delegation, SaveDelegation $save): RedirectResponse
    {
        abort_unless($request->user()->can('view', $delegation), 404);
        Gate::authorize('delete', $delegation);
        $save->delete($delegation, $request->user());

        return to_route('approval-delegations.index')->with('status', __('Delegasi dihapus.'));
    }
}
