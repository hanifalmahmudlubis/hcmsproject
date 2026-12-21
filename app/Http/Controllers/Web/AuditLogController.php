<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\System\Actions\AuditLogQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\System\AuditLogFilterRequest;
use Illuminate\View\View;

/** Pengaturan > Audit Log. Otorisasi: can:audit.view di route. */
class AuditLogController extends Controller
{
    public function index(AuditLogFilterRequest $request, AuditLogQuery $query): View
    {
        return view('settings.audit-logs.index', [
            'logs' => $query->search($request->validated()),
            'filters' => $request->validated(),
            'canSeeMoney' => $request->user()->can('payroll.view'),
        ]);
    }
}
