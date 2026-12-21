<?php

use App\Http\Controllers\Web\StubPageController;
use Illuminate\Support\Facades\Route;

// Pengaturan Sistem (M15/M16) — Tahap 1 stub. Alur Approval milik modul approval.
$page = fn (string $uri, string $title, string $name) => Route::get($uri, StubPageController::class)
    ->defaults('feature', 'system')->defaults('title', $title)->name($name);

$page('/settings/company', 'Perusahaan', 'settings.company')->middleware('can:system.configure');
$page('/settings/users', 'User & Role', 'settings.users.index')->middleware('can:system.configure');
$page('/settings/api-tokens', 'Token API', 'settings.api-tokens.index')->middleware('can:system.configure');
$page('/settings/audit-logs', 'Audit Log', 'settings.audit-logs.index')->middleware('can:audit.view');
