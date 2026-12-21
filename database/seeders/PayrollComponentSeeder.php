<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Payroll\Calculators;
use App\Domain\Payroll\Enums\PayrollComponentKind;
use App\Domain\Payroll\Models\PayrollComponent;
use Illuminate\Database\Seeder;

/**
 * Master komponen payroll (docs/05 §3). Hanya kode/nama/jenis — TANPA tarif.
 * Tarif & batas diisi ke payroll_settings / tax_* / ptkp_amounts ber-effective_from (Tahap 7).
 * calculator_class = class kalkulator (app/Domain/Payroll/Calculators) yang menghasilkan baris komponen; informatif, urutan di PayrollCalculator::ORDER.
 */
class PayrollComponentSeeder extends Seeder
{
    public function run(): void
    {
        $earning = PayrollComponentKind::EARNING;
        $deduction = PayrollComponentKind::DEDUCTION;
        $employer = PayrollComponentKind::EMPLOYER;

        // [code, name, kind, is_taxable]
        $components = [
            ['BASIC', 'Gaji Pokok', $earning, true],
            ['T_JAB', 'Tunjangan Jabatan', $earning, true],
            ['T_KIN', 'Tunjangan Kinerja', $earning, true],
            ['T_ANAK', 'Tunjangan Anak', $earning, true],
            ['T_DIK', 'Tunjangan Pendidikan (1×/tahun)', $earning, true], // guard: annual_allowance_payments
            ['OT', 'Upah Lembur', $earning, true],
            // TODO(verify): perlakuan pajak potongan BPJS karyawan (docs/05 §3 "Pengurang?", §8).
            ['BPJS_KES_E', 'BPJS Kesehatan (karyawan)', $deduction, false],
            ['JHT_E', 'JHT (karyawan)', $deduction, false],
            ['JP_E', 'JP (karyawan)', $deduction, false],
            ['PPH21', 'PPh 21', $deduction, false],
            ['ABSENCE', 'Potongan Alpha', $deduction, true], // mengurangi bruto (docs/05 §3)
            ['LOAN', 'Cicilan Pinjaman', $deduction, false],
            // TODO(verify): ADJ bisa pendapatan/potongan (amount bertanda di payroll_adjustments) & pajaknya "tergantung".
            ['ADJ', 'Adjustment Koreksi', $earning, true],
            // Kontribusi perusahaan = employer cost, tidak memotong gaji.
            // TODO(verify): mana yang menjadi penambah bruto pajak (docs/05 §3 "sebagian").
            ['BPJS_KES_C', 'BPJS Kesehatan (perusahaan)', $employer, false],
            ['JHT_C', 'JHT (perusahaan)', $employer, false],
            ['JP_C', 'JP (perusahaan)', $employer, false],
            ['JKK_C', 'JKK (perusahaan)', $employer, false],
            ['JKM_C', 'JKM (perusahaan)', $employer, false],
            ['THR', 'Tunjangan Hari Raya', $earning, true], // hanya run THR (docs/05 §4.10)
        ];

        $calculators = [
            'BASIC' => Calculators\BasicSalary::class, 'T_JAB' => Calculators\PositionAllowance::class,
            'T_KIN' => Calculators\PerformanceAllowance::class, 'T_ANAK' => Calculators\ChildAllowance::class,
            'T_DIK' => Calculators\EducationAllowance::class, 'OT' => Calculators\OvertimePay::class,
            'ABSENCE' => Calculators\AbsenceDeduction::class, 'ADJ' => Calculators\Adjustments::class,
            'THR' => Calculators\ThrAllowance::class, 'PPH21' => Calculators\IncomeTax::class, 'LOAN' => Calculators\LoanInstallment::class,
        ];

        foreach ($components as $i => [$code, $name, $kind, $taxable]) {
            PayrollComponent::updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'kind' => $kind, 'is_taxable' => $taxable, 'sort_order' => ($i + 1) * 10, 'is_active' => true,
                    'calculator_class' => $calculators[$code] ?? Calculators\Bpjs::class],
            );
        }
    }
}
