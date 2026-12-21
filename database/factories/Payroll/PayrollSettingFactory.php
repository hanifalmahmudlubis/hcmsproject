<?php

namespace Database\Factories\Payroll;

use App\Domain\Payroll\Models\PayrollSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PayrollSetting> */
class PayrollSettingFactory extends Factory
{
    protected $model = PayrollSetting::class;

    public function definition(): array
    {
        return [
            'key' => fake()->unique()->slug(2),
            'value' => ['todo' => true],
            'effective_from' => '2027-01-01',
        ];
    }
}
