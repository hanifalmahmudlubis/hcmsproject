<?php

use App\Http\Controllers\Web\StubPageController;
use Illuminate\Support\Facades\Route;

// Inbox & delegasi: setiap karyawan bisa jadi approver (atasan/delegatee/role) — scope di Policy, bukan permission menu.
Route::get('/approvals', StubPageController::class)->defaults('feature', 'approval')->defaults('title', 'Persetujuan')->name('approvals.inbox');
Route::get('/approvals/{approval}', StubPageController::class)->defaults('feature', 'approval')->defaults('title', 'Detail Persetujuan')->name('approvals.show');
Route::get('/approval-delegations', StubPageController::class)->defaults('feature', 'approval')->defaults('title', 'Delegasi Persetujuan')->name('approval-delegations.index');

Route::middleware('can:approval.flow.manage')->group(function () {
    Route::get('/settings/approval-flows', StubPageController::class)->defaults('feature', 'approval')->defaults('title', 'Alur Approval')->name('settings.approval-flows.index');
    Route::get('/settings/approval-flows/{type}', StubPageController::class)->defaults('feature', 'approval')->defaults('title', 'Ubah Alur Approval')->name('settings.approval-flows.edit');
});
