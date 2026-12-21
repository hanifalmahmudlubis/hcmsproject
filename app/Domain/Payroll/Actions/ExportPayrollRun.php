<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Actions;

use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Models\PayrollRun;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export run LOCKED/PUBLISHED (docs/08 payroll export, docs/10 §4.4): rekap (xlsx), transfer bank, laporan BPJS & PPh 21.
 * shortcut: "xlsx" = CSV UTF-8 BOM ber-delimiter ';' (dibuka Excel) karena tanpa library Excel; ganti bila dependency disetujui.
 */
class ExportPayrollRun
{
    public const FORMATS = ['xlsx', 'bank_csv', 'bpjs', 'pph21'];

    private const BPJS_CODES = ['BPJS_KES_E', 'BPJS_KES_C', 'JHT_E', 'JHT_C', 'JP_E', 'JP_C', 'JKK_C', 'JKM_C'];

    public function handle(PayrollRun $run, string $format, User $actor): StreamedResponse
    {
        if (! $run->status->isImmutable()) {
            throw DomainError::conflict('PAYROLL_RUN_NOT_LOCKED', __('Export hanya untuk run yang sudah dikunci atau dipublikasi.'));
        }
        $run->loadMissing('period');
        activity()->performedOn($run)->causedBy($actor)->event('payroll.run_exported')
            ->withProperties(['format' => $format, 'status' => $run->status->value])->log('payroll.run_exported');

        $delimiter = $format === 'bank_csv' ? ',' : ';';
        $name = sprintf('payroll-%d-%02d-%s-%s.csv', $run->period->year, $run->period->month, strtolower($run->type->value), $format);

        return response()->streamDownload(function () use ($run, $format, $delimiter, $actor) {
            $out = fopen('php://output', 'w');
            if ($format !== 'bank_csv') {
                fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            }
            foreach ($this->rows($run, $format, $actor) as $row) {
                fputcsv($out, array_map($this->cell(...), $row), $delimiter, '"', '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return iterable<list<string|int|null>> */
    private function rows(PayrollRun $run, string $format, User $actor): iterable
    {
        yield match ($format) {
            'xlsx' => [__('No. karyawan'), __('Nama'), __('Bruto'), __('Total potongan'), __('PPh 21'), __('THP')],
            'bank_csv' => [__('No. karyawan'), __('Nama'), __('Bank'), __('No. rekening'), __('Nominal')],
            'bpjs' => [__('No. karyawan'), __('Nama'), __('Dasar upah'), __('Dasar upah Kes'), __('Dasar upah JP'), ...self::BPJS_CODES],
            'pph21' => [__('No. karyawan'), __('Nama'), __('Bruto pajak'), __('Metode'), __('Kategori TER'), __('Tarif TER (%)'), __('PPh 21')],
        };

        $items = $run->items()->with(['employee', 'lines.component:id,code'])
            // Baris BOD hanya untuk approver payroll (docs/09 §3), selaras PayrollItemPolicy::isBod.
            ->when(! $actor->can('payroll.lock'), fn ($q) => $q->whereRaw("calculation_snapshot->'input'->'position'->>'bod_level' is null"));
        foreach ($items->lazyById(500) as $item) {
            /** @var PayrollItem $item */
            $emp = $item->employee;
            $meta = $item->calculation_snapshot['meta'] ?? [];
            yield match ($format) {
                'xlsx' => [$emp->employee_number, $emp->full_name, $item->gross, $item->total_deduction, $item->pph21, $item->take_home_pay],
                'bank_csv' => [$emp->employee_number, $emp->full_name, $emp->bank_name, $emp->bank_account_enc, $item->take_home_pay],
                'bpjs' => [$emp->employee_number, $emp->full_name, (int) ($meta['bpjs_base']['wage'] ?? 0), (int) ($meta['bpjs_base']['kes'] ?? 0),
                    (int) ($meta['bpjs_base']['jp'] ?? 0), ...$this->amounts($item, self::BPJS_CODES)],
                'pph21' => [$emp->employee_number, $emp->full_name, (int) ($meta['tax']['bruto'] ?? 0), $meta['tax']['method'] ?? null,
                    $meta['tax']['ter_category'] ?? null, $meta['tax']['ter_rate'] ?? null, $item->pph21],
            };
        }
    }

    /** @param list<string> $codes @return list<int> */
    private function amounts(PayrollItem $item, array $codes): array
    {
        $byCode = $item->lines->mapWithKeys(fn ($l) => [$l->component->code => $l->amount]);

        return array_map(fn (string $code) => (int) ($byCode[$code] ?? 0), $codes);
    }

    /** Cegah CSV/formula injection: teks diawali = + - @ dijadikan literal. */
    private function cell(mixed $value): string|int|null
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
