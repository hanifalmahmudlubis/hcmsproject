<?php

use App\Http\Controllers\Web\AuditLogController;
use App\Http\Controllers\Web\CompanySettingsController;
use App\Http\Controllers\Web\IntegrationTokenController;
use App\Http\Controllers\Web\TwoFactorController;
use App\Http\Controllers\Web\UserAccessController;
use Illuminate\Support\Facades\Route;

// Pengaturan Sistem (M15/M16). Alur Approval milik modul approval.
Route::middleware('can:system.configure')->group(function () {
    Route::get('/settings/company', [CompanySettingsController::class, 'edit'])->name('settings.company');
    Route::put('/settings/company', [CompanySettingsController::class, 'update'])->name('settings.company.update');

    Route::controller(UserAccessController::class)->group(function () {
        Route::get('/settings/users', 'index')->name('settings.users.index');
        Route::get('/settings/users/{user}', 'edit')->whereUuid('user')->name('settings.users.edit');
        Route::put('/settings/users/{user}/roles', 'updateRoles')->whereUuid('user')->name('settings.users.roles.update');
        Route::patch('/settings/users/{user}/status', 'updateStatus')->whereUuid('user')->name('settings.users.status.update');
    });

    Route::post('/settings/users/{user}/two-factor/reset', [TwoFactorController::class, 'reset'])->whereUuid('user')->name('settings.users.two-factor.reset');

    Route::controller(IntegrationTokenController::class)->group(function () {
        Route::get('/settings/api-tokens', 'index')->name('settings.api-tokens.index');
        Route::post('/settings/api-tokens', 'store')->name('settings.api-tokens.store');
        Route::delete('/settings/api-tokens/{token}', 'destroy')->whereUuid('token')->name('settings.api-tokens.destroy');
    });
});
Route::get('/settings/audit-logs', [AuditLogController::class, 'index'])->middleware('can:audit.view')->name('settings.audit-logs.index');
