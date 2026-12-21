<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Calculators;

use App\Support\Money;

/**
 * PPh 21 THR = TER(bruto reguler periode + THR) − PPh 21 reguler periode (selisih metode TER). Tanpa BPJS untuk THR.
 * Bruto reguler & PPh reguler diisi service (run REGULAR periode yang ada, atau hasil hitung bila belum ada).
 * Desember tetap memakai selisih TER; pajak tahunan run reguler Desember menyerap THR lewat YTD (run THR LOCKED).
 * TODO(verify): PMK 168/2023 (THR sebagai penghasilan teratur/tidak teratur pada TER) & lebih-bayar Desember.
 */
final class ThrTax implements ComponentCalculator
{
    public function __invoke(PayrollCalculation $calc): void
    {
        $thr = $calc->amount('THR');
        $reg = $calc->input['thr']['regular'] ?? ['bruto' => 0, 'pph21' => 0];
        $calc->meta['tax'] = ['bruto' => $thr, 'pension' => 0, 'method' => 'TER_DIFF', 'regular_bruto' => $reg['bruto'], 'regular_pph21' => $reg['pph21'],
            'regular_source' => $reg['source'] ?? null, 'ter_category' => $calc->input['tax_tables']['ter_category']];
        if ($thr === 0) {
            return;
        }
        $total = $reg['bruto'] + $thr;
        $pph = 0;
        foreach ($calc->input['tax_tables']['ter'] as [$min, $max, $rate]) {
            if ($total >= $min && ($max === null || $total <= $max)) {
                $calc->meta['tax']['ter_rate'] = $rate;
                $pph = Money::percent($total, $rate);
                break;
            }
        }
        $pph = max(0, $pph - $reg['pph21']);
        if ($pph > 0) {
            $calc->add('PPH21', $pph);
        }
    }
}
