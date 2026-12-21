<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Calculators;

use Carbon\CarbonImmutable;

/** §4.3 T_ANAK = min(anak_layak, max_anak) × tarif_per_anak. */
final class ChildAllowance implements ComponentCalculator
{
    public function __invoke(PayrollCalculation $calc): void
    {
        $setting = $calc->setting('allowance');
        $count = min(count(self::eligible($calc)), (int) $setting['child_max']);
        if ($count > 0) {
            $calc->add('T_ANAK', $count * (int) $setting['child_rate'], $count);
        }
    }

    /**
     * Anak tanggungan, belum menikah, belum bekerja, usia < batas (batas kuliah bila jenjang D3/S1).
     * Diurut lahir paling awal dulu agar pemilihan "maks N anak" deterministik.
     *
     * @return list<array<string, mixed>>
     */
    public static function eligible(PayrollCalculation $calc): array
    {
        $setting = $calc->setting('allowance');
        $on = CarbonImmutable::parse($calc->input['period']['end']);
        $children = array_values(array_filter($calc->input['children'], function (array $c) use ($setting, $on) {
            $student = in_array($c['education_level'], ['D3', 'S1'], true);
            $limit = (int) ($student ? $setting['child_student_age_limit'] : $setting['child_age_limit']);

            return $c['is_dependent'] && ! $c['is_married'] && ! $c['is_working']
                && $c['birth_date'] !== null && (int) CarbonImmutable::parse($c['birth_date'])->diffInYears($on) < $limit;
        }));
        usort($children, fn ($a, $b) => strcmp((string) $a['birth_date'], (string) $b['birth_date']));

        return $children;
    }
}
