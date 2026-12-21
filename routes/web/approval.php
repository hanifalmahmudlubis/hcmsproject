<?php

use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Http\Controllers\Web\ApprovalController;
use App\Http\Controllers\Web\ApprovalDelegationController;
use App\Http\Controllers\Web\ApprovalFlowController;
use App\Http\Controllers\Web\NotificationController;
use Illuminate\Support\Facades\Route;

// Inbox & delegasi: setiap karyawan bisa jadi approver (atasan/delegatee/role) — scope di Policy, bukan permission menu.
Route::get('/approvals', [ApprovalController::class, 'inbox'])->name('approvals.inbox');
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

Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->whereUuid('notification')->name('notifications.read');

Route::middleware('can:approval.flow.manage')->group(function () {
    Route::get('/settings/approval-flows', [ApprovalFlowController::class, 'index'])->name('settings.approval-flows.index');
    Route::get('/settings/approval-flows/{type}', [ApprovalFlowController::class, 'edit'])
        ->whereIn('type', array_column(ApprovalRequestType::cases(), 'value'))->name('settings.approval-flows.edit');
    Route::put('/settings/approval-flows/{type}', [ApprovalFlowController::class, 'update'])
        ->whereIn('type', array_column(ApprovalRequestType::cases(), 'value'))->name('settings.approval-flows.update');
});
