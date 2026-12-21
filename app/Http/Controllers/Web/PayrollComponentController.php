<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Payroll\Actions\SavePayrollComponent;
use App\Domain\Payroll\Models\PayrollComponent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\PayrollComponentRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Master komponen payroll (docs/10 PY3), payroll.configure. */
class PayrollComponentController extends Controller
{
    public function index(): View
    {
        return $this->page(null);
    }

    public function edit(PayrollComponent $component): View
    {
        return $this->page($component);
    }

    public function store(PayrollComponentRequest $request, SavePayrollComponent $save): RedirectResponse
    {
        Gate::authorize('create', PayrollComponent::class);
        $save->handle($request->validated(), $request->user());

        return to_route('payroll.components.index')->with('status', __('Komponen ditambahkan.'));
    }

    public function update(PayrollComponentRequest $request, PayrollComponent $component, SavePayrollComponent $save): RedirectResponse
    {
        Gate::authorize('update', $component);
        $save->handle($request->validated(), $request->user(), $component);

        return to_route('payroll.components.index')->with('status', __('Komponen diperbarui.'));
    }

    private function page(?PayrollComponent $editing): View
    {
        Gate::authorize('viewAny', PayrollComponent::class);

        return view('payroll.components', ['components' => PayrollComponent::query()->orderBy('sort_order')->orderBy('code')->get(), 'editing' => $editing]);
    }
}
