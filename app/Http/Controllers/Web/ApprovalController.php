<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Approval\Actions\ApprovalQueries;
use App\Domain\Approval\Enums\ApprovalActionType;
use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Domain\Approval\Services\ApprovalService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Approval\ApprovalActionRequest;
use App\Support\Exceptions\DomainError;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Inbox & detail approval (docs/10 §4.3). Error domain (403/409/422) dikembalikan sebagai pesan form. */
class ApprovalController extends Controller
{
    public function __construct(private readonly ApprovalQueries $queries, private readonly ApprovalService $service) {}

    public function inbox(Request $request): View
    {
        $type = ApprovalRequestType::tryFrom($request->string('type')->toString());

        return view('approvals.inbox', [
            'requests' => $this->queries->inbox($request->user(), $type),
            'type' => $type,
        ]);
    }

    public function show(Request $request, string $approvalRequest): View
    {
        $model = $this->queries->findVisible($request->user(), $approvalRequest);

        return view('approvals.show', [
            'approval' => $model,
            'canAct' => $request->user()->can('act', $model),
            'isRequester' => $request->user()->can('isRequester', $model),
        ]);
    }

    public function approve(ApprovalActionRequest $request, string $approvalRequest): RedirectResponse
    {
        return $this->act($request, $approvalRequest, ApprovalActionType::APPROVE);
    }

    public function reject(ApprovalActionRequest $request, string $approvalRequest): RedirectResponse
    {
        return $this->act($request, $approvalRequest, ApprovalActionType::REJECT);
    }

    public function return(ApprovalActionRequest $request, string $approvalRequest): RedirectResponse
    {
        return $this->act($request, $approvalRequest, ApprovalActionType::RETURN);
    }

    public function resubmit(Request $request, string $approvalRequest): RedirectResponse
    {
        $model = $this->queries->findVisible($request->user(), $approvalRequest);

        return $this->attempt(fn () => $this->service->resubmit($model, $request->user()), $approvalRequest)
            ?? to_route('approvals.show', $approvalRequest)->with('status', __('Pengajuan dikirim ulang.'));
    }

    public function cancel(ApprovalActionRequest $request, string $approvalRequest): RedirectResponse
    {
        $model = $this->queries->findVisible($request->user(), $approvalRequest);

        return $this->attempt(fn () => $this->service->cancel($model, $request->user(), $request->note()), $approvalRequest)
            ?? to_route('approvals.show', $approvalRequest)->with('status', __('Pembatalan diproses.'));
    }

    private function act(ApprovalActionRequest $request, string $id, ApprovalActionType $action): RedirectResponse
    {
        $model = $this->queries->findVisible($request->user(), $id);

        // sukses → kembali ke inbox (pengajuan sudah tidak menunggu saya)
        return $this->attempt(fn () => $this->service->act($model, $request->user(), $action, $request->note(), $request->step()), $id)
            ?? to_route('approvals.inbox')->with('status', __('Aksi tersimpan.'));
    }

    /** Jalankan aksi; error domain → redirect ke detail dengan pesan, sukses → null. */
    private function attempt(Closure $callback, string $id): ?RedirectResponse
    {
        try {
            $callback();

            return null;
        } catch (DomainError $e) {
            return to_route('approvals.show', $id)->withErrors($e->details ?: ['action' => $e->getMessage()]);
        }
    }
}
