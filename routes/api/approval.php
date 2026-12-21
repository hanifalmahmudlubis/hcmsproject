<?php

use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

Route::get('/approvals/inbox', NotImplementedController::class)->defaults('feature', 'approval')->name('approvals.inbox');
Route::get('/approvals/{approval}', NotImplementedController::class)->defaults('feature', 'approval')->name('approvals.show');
Route::post('/approvals/{approval}/approve', NotImplementedController::class)->defaults('feature', 'approval')->name('approvals.approve');
Route::post('/approvals/{approval}/reject', NotImplementedController::class)->defaults('feature', 'approval')->name('approvals.reject');
Route::post('/approvals/{approval}/return', NotImplementedController::class)->defaults('feature', 'approval')->name('approvals.return');

Route::get('/approval-delegations', NotImplementedController::class)->defaults('feature', 'approval')->name('approval-delegations.index');
Route::post('/approval-delegations', NotImplementedController::class)->defaults('feature', 'approval')->name('approval-delegations.store');
Route::delete('/approval-delegations/{delegation}', NotImplementedController::class)->defaults('feature', 'approval')->name('approval-delegations.destroy');

Route::get('/approval-flows/{type}', NotImplementedController::class)->defaults('feature', 'approval')->middleware('can:approval.flow.manage')->name('approval-flows.show');
Route::put('/approval-flows/{type}', NotImplementedController::class)->defaults('feature', 'approval')->middleware('can:approval.flow.manage')->name('approval-flows.update');
