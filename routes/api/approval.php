<?php

use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Http\Controllers\Api\V1\ApprovalController;
use App\Http\Controllers\Api\V1\ApprovalDelegationController;
use App\Http\Controllers\Api\V1\ApprovalFlowController;
use Illuminate\Support\Facades\Route;

Route::get('/approvals/inbox', [ApprovalController::class, 'inbox'])->name('approvals.inbox');
Route::prefix('/approvals/{approvalRequest}')->whereUuid('approvalRequest')->name('approvals.')->group(function () {
    Route::get('/', [ApprovalController::class, 'show'])->name('show');
    Route::post('/approve', [ApprovalController::class, 'approve'])->name('approve');
    Route::post('/reject', [ApprovalController::class, 'reject'])->name('reject');
    Route::post('/return', [ApprovalController::class, 'return'])->name('return');
    Route::post('/resubmit', [ApprovalController::class, 'resubmit'])->name('resubmit');
    Route::post('/cancel', [ApprovalController::class, 'cancel'])->name('cancel');
});

Route::get('/approval-delegations', [ApprovalDelegationController::class, 'index'])->name('approval-delegations.index');
Route::post('/approval-delegations', [ApprovalDelegationController::class, 'store'])->name('approval-delegations.store');
Route::delete('/approval-delegations/{delegation}', [ApprovalDelegationController::class, 'destroy'])->whereUuid('delegation')->name('approval-delegations.destroy');

Route::middleware('can:approval.flow.manage')->whereIn('type', array_column(ApprovalRequestType::cases(), 'value'))->group(function () {
    Route::get('/approval-flows/{type}', [ApprovalFlowController::class, 'show'])->name('approval-flows.show');
    Route::put('/approval-flows/{type}', [ApprovalFlowController::class, 'update'])->name('approval-flows.update');
});
