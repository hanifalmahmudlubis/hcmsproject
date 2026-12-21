<?php

namespace Database\Factories\Payroll;

use App\Domain\Payroll\Enums\OvertimeDayType;
use App\Domain\Payroll\Models\OvertimeRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OvertimeRule> */
class OvertimeRuleFactory extends Factory
{
    protected $model = OvertimeRule::class;

    public function definition(): array
    {
        return [
            'day_type' => OvertimeDayType::WORKDAY,
            'hour_from' => 1,
            'hour_to' => 1,
            'multiplier' => '1.00',
            'effective_from' => '2027-01-01',
        ];
    }
}
