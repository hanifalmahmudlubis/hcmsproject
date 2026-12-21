<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Payroll\Actions\CreateEmployeeLoan;
use App\Domain\Payroll\Models\EmployeeLoan;
use App\Http\Controllers\Api\V1\EmployeeLoanController as Api;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\EmployeeLoanRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Pinjaman karyawan, payroll.manage. */
class EmployeeLoanController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', EmployeeLoan::class);

        return view('payroll.loans', [
            'loans' => EmployeeLoan::query()->with(Api::RELATIONS)->latest('id')->paginate(50),
            'employees' => PayrollAdjustmentController::employeeOptions(),
            'periods' => PayrollAdjustmentController::periodOptions(),
        ]);
    }

    public function store(EmployeeLoanRequest $request, CreateEmployeeLoan $create): RedirectResponse
    {
        Gate::authorize('create', EmployeeLoan::class);
        $create->handle($request->validated(), $request->user());

        return to_route('payroll.loans.index')->with('status', __('Pinjaman disimpan.'));
    }
}
