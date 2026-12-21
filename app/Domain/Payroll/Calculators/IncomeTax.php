<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Calculators;

use App\Support\Money;

/**
 * §4.7 PPh 21 skema TER (Jan–Nov) & masa terakhir (Desember / bulan terakhir kerja) dengan tarif Pasal 17.
 * Bruto bulan = earning kena pajak − potongan kena pajak (ABSENCE) + premi employer kena pajak (setting tax.employer_taxable).
 * TODO(verify): perlakuan lebih bayar Desember (PPH21 negatif dicatat apa adanya + flag), karyawan tanpa NPWP.
 */
final class IncomeTax implements ComponentCalculator
{
    public function __invoke(PayrollCalculation $calc): void
    {
        $tax = $calc->setting('tax');
        $bruto = 0;
        foreach ($calc->lines as $code => $line) {
            $component = $calc->input['components'][$code] ?? null;
            if (! $component) {
                continue;
            }
            $bruto += match (true) {
                $component['kind'] === 'EARNING' && $component['is_taxable'] => $line['amount'],
                $component['kind'] === 'DEDUCTION' && $component['is_taxable'] => -$line['amount'],
                $component['kind'] === 'EMPLOYER' && in_array($code, $tax['employer_taxable'], true) => $line['amount'],
                default => 0,
            };
        }
        $bruto = max(0, $bruto);
        $pension = $calc->amount('JHT_E') + $calc->amount('JP_E');
        $calc->meta['tax'] = ['bruto' => $bruto, 'pension' => $pension];

        $pph = $calc->input['final_period'] ? $this->annual($calc, $bruto, $pension, $tax) : $this->ter($calc, $bruto);
        if ($pph !== 0) {
            $calc->add('PPH21', $pph);
        }
        if ($pph < 0) {
            $calc->meta['flags'][] = 'PPH21_OVERPAID';
        }
    }

    private function ter(PayrollCalculation $calc, int $bruto): int
    {
        foreach ($calc->input['tax_tables']['ter'] as [$min, $max, $rate]) {
            if ($bruto >= $min && ($max === null || $bruto <= $max)) {
                $calc->meta['tax'] += ['method' => 'TER', 'ter_category' => $calc->input['tax_tables']['ter_category'], 'ter_rate' => $rate];

                return Money::percent($bruto, $rate);
            }
        }

        return 0;
    }

    /** @param array<string, mixed> $tax */
    private function annual(PayrollCalculation $calc, int $bruto, int $pension, array $tax): int
    {
        $ytd = $calc->input['ytd'];
        $annualBruto = $ytd['bruto'] + $bruto;
        $positionCost = min(Money::percent($annualBruto, $tax['position_cost_percent']), (int) $tax['position_cost_annual_max']);
        $neto = $annualBruto - $positionCost - ($ytd['pension'] + $pension);
        $pkp = intdiv(max(0, $neto - (int) $calc->input['tax_tables']['ptkp']), 1000) * 1000; // dibulatkan ke bawah ribuan

        $annualTax = 0;
        foreach ($calc->input['tax_tables']['progressive'] as [$min, $max, $rate]) {
            $lower = max(0, $min - 1); // min_pkp disimpan sebagai batas bawah inklusif (0, 60.000.001, …)
            if ($pkp > $lower) {
                $annualTax += Money::percent(($max === null ? $pkp : min($pkp, $max)) - $lower, $rate);
            }
        }
        $calc->meta['tax'] += ['method' => 'ANNUAL', 'annual_bruto' => $annualBruto, 'position_cost' => $positionCost,
            'neto' => $neto, 'ptkp' => (int) $calc->input['tax_tables']['ptkp'], 'pkp' => $pkp, 'annual_tax' => $annualTax, 'ytd_pph21' => $ytd['pph21']];

        return $annualTax - $ytd['pph21'];
    }
}
