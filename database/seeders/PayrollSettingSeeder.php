<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Payroll\Models\OvertimeRule;
use App\Domain\Payroll\Models\PayrollSetting;
use App\Domain\Payroll\Models\PtkpAmount;
use App\Domain\Payroll\Models\TaxProgressiveRate;
use App\Domain\Payroll\Models\TaxTerRate;
use Illuminate\Database\Seeder;

/**
 * Tarif & batas payroll ber-effective_from (docs/05 §4). Persentase = string desimal (%), uang = int rupiah.
 *
 * TODO(verify): SEMUA angka regulasi di bawah diambil dari referensi per penulisan (docs/05 disclaimer) dan WAJIB
 * diverifikasi konsultan pajak/HR legal sebelum produksi — terutama tabel TER (lampiran PP 58/2023), batas upah JP
 * tahun berjalan, kelompok risiko JKK, dan upah lembur PP 35/2021. Nilai tunjangan perusahaan = CONTOH DEMO.
 */
class PayrollSettingSeeder extends Seeder
{
    private const FROM = '2024-01-01';

    public function run(): void
    {
        $settings = [
            // TODO(verify): tarif BPJS & batas upah (Kes 12 jt; JP berubah tiap Maret).
            ['bpjs', self::FROM, [
                'kes_employee' => '1', 'kes_employer' => '4', 'kes_wage_cap' => 12_000_000,
                'jht_employee' => '2', 'jht_employer' => '3.7',
                'jp_employee' => '1', 'jp_employer' => '2', 'jp_wage_cap' => 10_042_300,
                'jkk_employer' => '0.24', // TODO(verify): kelompok risiko usaha (0,24%–1,74%)
                'jkm_employer' => '0.3',
            ]],
            ['bpjs', '2025-03-01', [
                'kes_employee' => '1', 'kes_employer' => '4', 'kes_wage_cap' => 12_000_000,
                'jht_employee' => '2', 'jht_employer' => '3.7',
                'jp_employee' => '1', 'jp_employer' => '2', 'jp_wage_cap' => 10_547_400,
                'jkk_employer' => '0.24',
                'jkm_employer' => '0.3',
            ]],
            // Kebijakan perusahaan (CONTOH DEMO, bukan regulasi).
            ['allowance', self::FROM, [
                'position_by_bod_level' => ['0' => 15_000_000, '1' => 10_000_000, '2' => 6_000_000, '3' => 3_500_000, '4' => 2_000_000],
                'child_rate' => 250_000, 'child_max' => 3, 'child_age_limit' => 21, 'child_student_age_limit' => 25,
                'education_rates' => ['SD' => 1_000_000, 'SMP' => 1_500_000, 'SMA' => 2_000_000, 'D3' => 3_000_000, 'S1' => 3_500_000],
                'education_pay_month' => 7,
            ]],
            // Uang harian perjalanan dinas per zona & level BOD ("staff" = jabatan non-struktural). TODO(verify): kebijakan perusahaan — angka CONTOH DEMO.
            ['business_trip', self::FROM, ['per_diem' => [
                'DOMESTIC' => ['0' => 1_500_000, '1' => 1_000_000, '2' => 750_000, '3' => 600_000, '4' => 500_000, 'staff' => 400_000],
                'OVERSEAS' => ['0' => 3_000_000, '1' => 2_500_000, '2' => 2_000_000, '3' => 1_500_000, '4' => 1_250_000, 'staff' => 1_000_000],
            ]]],
            ['tukin', self::FROM, [
                'performance_factors' => ['ISTIMEWA' => '1.2', 'BAIK' => '1', 'CUKUP' => '0.8', 'KURANG' => '0.5'],
                'default_category' => 'BAIK',
                'absence_cut_percent_per_alpha' => '5',
            ]],
            // Ambang skor kinerja → kategori (PerformanceService::thresholds). TODO(verify): kebijakan perusahaan — angka CONTOH.
            ['performance', self::FROM, ['thresholds' => ['ISTIMEWA' => '90', 'BAIK' => '75', 'CUKUP' => '60']]],
            // TODO(verify): pembagi 173 & aturan 75% upah (PP 35/2021) — 75% belum diterapkan.
            ['overtime', self::FROM, ['hourly_divisor' => 173, 'rounding_minutes' => 30]],
            // TODO(verify): biaya jabatan 5% maks 6 jt/thn; komponen employer yang menambah bruto pajak.
            ['tax', self::FROM, [
                'position_cost_percent' => '5', 'position_cost_annual_max' => 6_000_000,
                'employer_taxable' => ['JKK_C', 'JKM_C', 'BPJS_KES_C'],
                'ter_category' => ['TK/0' => 'A', 'TK/1' => 'A', 'K/0' => 'A', 'TK/2' => 'B', 'TK/3' => 'B', 'K/1' => 'B', 'K/2' => 'B', 'K/3' => 'C'],
            ]],
        ];
        foreach ($settings as [$key, $from, $value]) {
            PayrollSetting::query()->updateOrCreate(['key' => $key, 'effective_from' => $from], ['value' => $value]);
        }

        // TODO(verify): PTKP (PMK 101/2016, masih berlaku per penulisan).
        foreach (['TK/0' => 54_000_000, 'TK/1' => 58_500_000, 'TK/2' => 63_000_000, 'TK/3' => 67_500_000,
            'K/0' => 58_500_000, 'K/1' => 63_000_000, 'K/2' => 67_500_000, 'K/3' => 72_000_000] as $status => $amount) {
            PtkpAmount::query()->updateOrCreate(['status' => $status, 'effective_from' => self::FROM], ['amount' => $amount]);
        }

        // TODO(verify): tarif Pasal 17 (UU HPP).
        if (! TaxProgressiveRate::query()->where('effective_from', self::FROM)->exists()) {
            foreach ([[0, 60_000_000, '5'], [60_000_001, 250_000_000, '15'], [250_000_001, 500_000_000, '25'],
                [500_000_001, 5_000_000_000, '30'], [5_000_000_001, null, '35']] as [$min, $max, $rate]) {
                TaxProgressiveRate::query()->create(['min_pkp' => $min, 'max_pkp' => $max, 'rate' => $rate, 'effective_from' => self::FROM]);
            }
        }

        // TODO(verify): lampiran PP 58/2023. Format: [batas atas penghasilan bruto bulanan (inklusif), tarif %]; null = tanpa batas.
        if (! TaxTerRate::query()->where('effective_from', self::FROM)->exists()) {
            foreach (self::TER as $category => $brackets) {
                $min = 0;
                foreach ($brackets as [$max, $rate]) {
                    TaxTerRate::query()->create(['category' => $category, 'min_income' => $min, 'max_income' => $max, 'rate' => $rate, 'effective_from' => self::FROM]);
                    $min = $max === null ? $min : $max + 1;
                }
            }
        }

        // TODO(verify): PP 35/2021 — pola 5 hari kerja/minggu.
        if (! OvertimeRule::query()->where('effective_from', self::FROM)->exists()) {
            foreach ([['WORKDAY', 1, 1, '1.5'], ['WORKDAY', 2, 24, '2'],
                ['REST_DAY', 1, 8, '2'], ['REST_DAY', 9, 9, '3'], ['REST_DAY', 10, 12, '4']] as [$type, $from, $to, $mult]) {
                OvertimeRule::query()->create(['day_type' => $type, 'hour_from' => $from, 'hour_to' => $to, 'multiplier' => $mult, 'effective_from' => self::FROM]);
            }
        }
    }

    /** @var array<string, list<array{0: ?int, 1: string}>> */
    private const TER = [
        'A' => [[5_400_000, '0'], [5_650_000, '0.25'], [5_950_000, '0.5'], [6_300_000, '0.75'], [6_750_000, '1'], [7_500_000, '1.25'],
            [8_550_000, '1.5'], [9_650_000, '1.75'], [10_050_000, '2'], [10_350_000, '2.25'], [10_700_000, '2.5'], [11_050_000, '3'],
            [11_600_000, '3.5'], [12_500_000, '4'], [13_750_000, '5'], [15_100_000, '6'], [16_950_000, '7'], [19_750_000, '8'],
            [24_150_000, '9'], [26_450_000, '10'], [28_000_000, '11'], [30_050_000, '12'], [32_400_000, '13'], [35_400_000, '14'],
            [39_100_000, '15'], [43_850_000, '16'], [47_800_000, '17'], [51_400_000, '18'], [56_300_000, '19'], [62_200_000, '20'],
            [68_600_000, '21'], [77_500_000, '22'], [89_000_000, '23'], [103_000_000, '24'], [125_000_000, '25'], [157_000_000, '26'],
            [206_000_000, '27'], [337_000_000, '28'], [454_000_000, '29'], [550_000_000, '30'], [695_000_000, '31'], [910_000_000, '32'],
            [1_400_000_000, '33'], [null, '34']],
        'B' => [[6_200_000, '0'], [6_500_000, '0.25'], [6_850_000, '0.5'], [7_300_000, '0.75'], [9_200_000, '1'], [10_750_000, '1.5'],
            [11_250_000, '2'], [11_600_000, '2.5'], [12_600_000, '3'], [13_600_000, '4'], [14_950_000, '5'], [16_400_000, '6'],
            [18_450_000, '7'], [21_850_000, '8'], [26_000_000, '9'], [27_700_000, '10'], [29_350_000, '11'], [31_450_000, '12'],
            [33_950_000, '13'], [37_100_000, '14'], [41_100_000, '15'], [45_800_000, '16'], [49_500_000, '17'], [53_800_000, '18'],
            [58_500_000, '19'], [64_000_000, '20'], [71_000_000, '21'], [80_000_000, '22'], [93_000_000, '23'], [109_000_000, '24'],
            [129_000_000, '25'], [163_000_000, '26'], [211_000_000, '27'], [374_000_000, '28'], [459_000_000, '29'], [555_000_000, '30'],
            [704_000_000, '31'], [957_000_000, '32'], [1_405_000_000, '33'], [null, '34']],
        'C' => [[6_600_000, '0'], [6_950_000, '0.25'], [7_350_000, '0.5'], [7_800_000, '0.75'], [8_850_000, '1'], [9_800_000, '1.25'],
            [10_950_000, '1.5'], [11_200_000, '1.75'], [12_050_000, '2'], [12_950_000, '3'], [14_150_000, '4'], [15_550_000, '5'],
            [17_050_000, '6'], [19_500_000, '7'], [22_700_000, '8'], [26_600_000, '9'], [28_100_000, '10'], [30_100_000, '11'],
            [32_600_000, '12'], [35_400_000, '13'], [38_900_000, '14'], [43_000_000, '15'], [47_400_000, '16'], [51_200_000, '17'],
            [55_800_000, '18'], [60_400_000, '19'], [66_700_000, '20'], [74_500_000, '21'], [83_200_000, '22'], [95_600_000, '23'],
            [110_000_000, '24'], [134_000_000, '25'], [169_000_000, '26'], [221_000_000, '27'], [390_000_000, '28'], [463_000_000, '29'],
            [561_000_000, '30'], [709_000_000, '31'], [965_000_000, '32'], [1_419_000_000, '33'], [null, '34']],
    ];
}
