<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Approval\Actions\ApprovalQueries;
use App\Domain\Approval\Actions\SaveApprovalFlow;
use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Approval\ApprovalFlowRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/** Pengaturan > Alur Approval. Otorisasi: can:approval.flow.manage di route. */
class ApprovalFlowController extends Controller
{
    public function __construct(private readonly ApprovalQueries $queries) {}

    public function index(): View
    {
        return view('settings.approval-flows.index', ['flows' => $this->queries->flowsByType()]);
    }

    public function edit(string $type): View
    {
        $flow = $this->queries->flow(ApprovalRequestType::tryFrom($type) ?? abort(404));

        return view('settings.approval-flows.edit', [
            'flow' => $flow,
            'userPublicIds' => $this->queries->userPublicIds($flow),
            'roles' => Role::query()->orderBy('name')->pluck('name'),
        ]);
    }

    public function update(ApprovalFlowRequest $request, string $type, SaveApprovalFlow $save): RedirectResponse
    {
        $flow = $save->handle($this->queries->flow(ApprovalRequestType::tryFrom($type) ?? abort(404)), $request->validated(), $request->user());

        return to_route('settings.approval-flows.edit', $type)->with('status', __('Alur approval :name disimpan.', ['name' => $flow->name]));
    }
}
