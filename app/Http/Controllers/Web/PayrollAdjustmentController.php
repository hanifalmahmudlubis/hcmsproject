<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Employee\Models\Employee;
use App\Domain\Payroll\Actions\CreatePayrollAdjustment;
use App\Domain\Payroll\Models\PayrollAdjustment;
use App\Domain\Payroll\Models\PayrollComponent;
use App\Domain\Payroll\Models\PayrollPeriod;
use App\Http\Controllers\Api\V1\PayrollAdjustmentController as Api;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\PayrollAdjustmentRequest;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Adjustment payroll (docs/10 PY4), payroll.configure. */
class PayrollAdjustmentController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', PayrollAdjustment::class);

        return view('payroll.adjustments', [
            'adjustments' => PayrollAdjustment::query()->with(Api::RELATIONS)->latest('id')->paginate(50),
            'employees' => self::employeeOptions(),
            'periods' => self::periodOptions(),
            'components' => PayrollComponent::query()->where('is_active', true)->whereIn('kind', ['EARNING', 'DEDUCTION'])
                ->orderBy('sort_order')->get()->mapWithKeys(fn ($c) => [$c->code => "{$c->code} — {$c->name}"]),
        ]);
    }

    public function store(PayrollAdjustmentRequest $request, CreatePayrollAdjustment $create): RedirectResponse
    {
        Gate::authorize('create', PayrollAdjustment::class);

        try {
            $create->handle($request->validated(), $request->user());
        } catch (DomainError $e) {
            return back()->withErrors(['target_period_id' => $e->getMessage()])->withInput();
        }

        return to_route('payroll.adjustments.index')->with('status', __('Adjustment disimpan.'));
    }

    /**
     * shortcut: dropdown semua karyawan aktif; ganti pencarian (Livewire/autocomplete) bila karyawan > ~2.000.
     *
     * @return array<string, string>
     */
    public static function employeeOptions(): array
    {
        return Employee::query()->where('status', 'ACTIVE')->orderBy('employee_number')->get(['public_id', 'employee_number', 'full_name'])
            ->mapWithKeys(fn ($e) => [$e->public_id => "{$e->employee_number} — {$e->full_name}"])->all();
    }

    /** @return array<string, string> */
    public static function periodOptions(): array
    {
        return PayrollPeriod::query()->orderByDesc('year')->orderByDesc('month')->limit(24)->get()
            ->mapWithKeys(fn ($p) => [$p->public_id => sprintf('%02d/%d', $p->month, $p->year)])->all();
    }
}
