<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Payroll\Actions\GeneratePayslipPdf;
use App\Domain\Payroll\Models\PayrollItem;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Slip gaji (docs/10 §4.5). Akses: pemilik (run PUBLISHED) atau payroll.view; selain itu 404 agar tidak membocorkan keberadaan. */
class PayslipController extends Controller
{
    public function index(Request $request): View
    {
        return view('payslips.index', ['items' => PayrollItem::query()->ownPublished($request->user())->with('run.period')->paginate(24)]);
    }

    public function show(PayrollItem $payslip): View
    {
        abort_if(Gate::denies('view', $payslip), 404);

        return view('payslips.show', ['item' => $payslip->load(['run.period', 'employee', 'lines' => fn ($q) => $q->orderBy('id'), 'lines.component'])]);
    }

    /** Route bertanda tangan (5 menit). PDF belum ada (job belum jalan) → dibuat sinkron. */
    public function download(PayrollItem $payslip, GeneratePayslipPdf $generate): StreamedResponse
    {
        abort_if(Gate::denies('view', $payslip), 404);
        $disk = Storage::disk(GeneratePayslipPdf::disk());
        $path = $payslip->payslip_path && $disk->exists($payslip->payslip_path) ? $payslip->payslip_path : $generate->handle($payslip);
        $period = $payslip->run->period;

        return $disk->response($path, sprintf('slip-gaji-%d-%02d.pdf', $period->year, $period->month), [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
