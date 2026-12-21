<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Payroll\Actions\CreatePayrollSetting;
use App\Domain\Payroll\Models\PayrollSetting;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\PayrollSettingRequest;
use App\Http\Resources\Payroll\PayrollSettingResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Pengaturan tarif ber-effective_from, payroll.configure. Hanya tambah versi; tidak ada edit/hapus. */
class PayrollSettingController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', PayrollSetting::class);

        return PayrollSettingResource::collection(PayrollSetting::query()->orderBy('key')->orderByDesc('effective_from')->get());
    }

    public function store(PayrollSettingRequest $request, CreatePayrollSetting $create): JsonResponse
    {
        Gate::authorize('create', PayrollSetting::class);

        return (new PayrollSettingResource($create->handle($request->validated(), $request->user())))->response()->setStatusCode(201);
    }
}
