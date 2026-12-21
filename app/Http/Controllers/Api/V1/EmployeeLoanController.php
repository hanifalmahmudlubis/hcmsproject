<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Payroll\Actions\CreateEmployeeLoan;
use App\Domain\Payroll\Models\EmployeeLoan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\EmployeeLoanRequest;
use App\Http\Resources\Payroll\EmployeeLoanResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Pinjaman karyawan, payroll.manage. */
class EmployeeLoanController extends Controller
{
    public const RELATIONS = ['employee:id,public_id,employee_number,full_name', 'startPeriod:id,public_id,year,month'];

    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', EmployeeLoan::class);

        return EmployeeLoanResource::collection(EmployeeLoan::query()->with(self::RELATIONS)->latest('id')->paginate(50));
    }

    public function store(EmployeeLoanRequest $request, CreateEmployeeLoan $create): JsonResponse
    {
        Gate::authorize('create', EmployeeLoan::class);

        return (new EmployeeLoanResource($create->handle($request->validated(), $request->user())->load(self::RELATIONS)))->response()->setStatusCode(201);
    }
}
