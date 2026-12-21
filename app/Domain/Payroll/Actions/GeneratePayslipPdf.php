<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Actions;

use App\Domain\Organization\Services\SupervisorResolver;
use App\Domain\Payroll\Models\PayrollItem;
use App\Support\CompanySettings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/** Slip gaji PDF (docs/05 §6) ke disk privat: payslips/{year}/{month}/{item public_id}.pdf. Mengisi payslip_path. */
class GeneratePayslipPdf
{
    public function __construct(private readonly SupervisorResolver $resolver, private readonly CompanySettings $company) {}

    public static function disk(): string
    {
        return (string) config('hcms.payroll.payslip_disk', 'local');
    }

    public function handle(PayrollItem $item): string
    {
        $item->loadMissing(['run.period', 'employee', 'lines' => fn ($q) => $q->orderBy('id'), 'lines.component']);
        $period = $item->run->period;
        $position = $this->resolver->primaryPosition($item->employee, $period->end_date)?->loadMissing('orgUnit');

        $pdf = Pdf::loadView('payslips.pdf', [
            'item' => $item,
            'period' => $period,
            'position' => $position,
            'company' => ['name' => $this->company->get('name'), 'address' => $this->company->get('address'), 'npwp' => $this->company->get('npwp')],
            'documentNumber' => self::documentNumber($item),
        ]);

        $path = sprintf('payslips/%d/%02d/%s.pdf', $period->year, $period->month, $item->public_id);
        Storage::disk(self::disk())->put($path, $pdf->output());
        $item->forceFill(['payslip_path' => $path])->saveQuietly();

        return $path;
    }

    public static function documentNumber(PayrollItem $item): string
    {
        $period = $item->run->period;

        return sprintf('SG/%d%02d/%s', $period->year, $period->month, strtoupper(substr($item->public_id, 0, 8)));
    }
}
