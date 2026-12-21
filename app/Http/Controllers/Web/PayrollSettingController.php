<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Payroll\Actions\CreatePayrollSetting;
use App\Domain\Payroll\Models\PayrollSetting;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\PayrollSettingRequest;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Tarif & pengaturan payroll per versi effective_from (docs/10 PY3), payroll.configure. */
class PayrollSettingController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', PayrollSetting::class);

        return view('payroll.settings', [
            'settings' => PayrollSetting::query()->orderBy('key')->orderByDesc('effective_from')->get()->groupBy('key'),
            'keys' => PayrollSettingRequest::KEYS,
        ]);
    }

    public function store(PayrollSettingRequest $request, CreatePayrollSetting $create): RedirectResponse
    {
        Gate::authorize('create', PayrollSetting::class);

        try {
            $create->handle($request->validated(), $request->user());
        } catch (DomainError $e) {
            return back()->withErrors(['effective_from' => $e->getMessage()])->withInput();
        }

        return to_route('payroll.settings.index')->with('status', __('Versi pengaturan baru disimpan.'));
    }
}
