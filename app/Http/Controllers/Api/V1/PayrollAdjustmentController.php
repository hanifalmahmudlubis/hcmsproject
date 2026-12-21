<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Payroll\Actions\CreatePayrollAdjustment;
use App\Domain\Payroll\Models\PayrollAdjustment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\PayrollAdjustmentRequest;
use App\Http\Resources\Payroll\PayrollAdjustmentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Adjustment koreksi payroll (docs/05 §2), payroll.configure. */
class PayrollAdjustmentController extends Controller
{
    public const RELATIONS = ['employee:id,public_id,employee_number,full_name', 'targetPeriod:id,public_id,year,month', 'component:id,code', 'creator:id,name'];

    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', PayrollAdjustment::class);

        return PayrollAdjustmentResource::collection(PayrollAdjustment::query()->with(self::RELATIONS)->latest('id')->paginate(50));
    }

    public function store(PayrollAdjustmentRequest $request, CreatePayrollAdjustment $create): JsonResponse
    {
        Gate::authorize('create', PayrollAdjustment::class);
        $adjustment = $create->handle($request->validated(), $request->user());

        return (new PayrollAdjustmentResource($adjustment->load(self::RELATIONS)))->response()->setStatusCode(201);
    }
}
