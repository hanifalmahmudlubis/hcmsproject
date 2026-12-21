<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Payroll\Models\PayrollItem;
use App\Http\Controllers\Controller;
use App\Http\Resources\Payroll\PayslipResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\URL;

/** Slip gaji milik sendiri (docs/08). Item orang lain / run belum PUBLISHED → 404 (TC-SEC-01). */
class PayslipController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return PayslipResource::collection(PayrollItem::query()->ownPublished($request->user())->with('run.period')->paginate(24));
    }

    /** Deviasi docs/08 (302): 200 {data:{url}} agar klien API bisa menyimpan/membuka URL bertanda tangan 5 menit. */
    public function download(Request $request, string $payslip): JsonResponse
    {
        $item = PayrollItem::query()->ownPublished($request->user())->where('payroll_items.public_id', $payslip)->firstOrFail();

        return response()->json(['data' => [
            'url' => URL::temporarySignedRoute('payslips.download', now()->addMinutes(5), ['payslip' => $item->public_id]),
            'expires_in' => 300,
        ]]);
    }
}
