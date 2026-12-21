<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Payroll\Actions\SavePayrollComponent;
use App\Domain\Payroll\Models\PayrollComponent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\PayrollComponentRequest;
use App\Http\Resources\Payroll\PayrollComponentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Master komponen payroll, payroll.configure. Route key = code. */
class PayrollComponentController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', PayrollComponent::class);

        return PayrollComponentResource::collection(PayrollComponent::query()->orderBy('sort_order')->orderBy('code')->get());
    }

    public function store(PayrollComponentRequest $request, SavePayrollComponent $save): JsonResponse
    {
        Gate::authorize('create', PayrollComponent::class);

        return (new PayrollComponentResource($save->handle($request->validated(), $request->user())))->response()->setStatusCode(201);
    }

    public function update(PayrollComponentRequest $request, PayrollComponent $component, SavePayrollComponent $save): PayrollComponentResource
    {
        Gate::authorize('update', $component);

        return new PayrollComponentResource($save->handle($request->validated(), $request->user(), $component));
    }
}
