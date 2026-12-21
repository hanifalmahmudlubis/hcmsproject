<?php

namespace Database\Factories\Payroll;

use App\Domain\Payroll\Enums\PayrollRunStatus;
use App\Domain\Payroll\Enums\PayrollRunType;
use App\Domain\Payroll\Models\PayrollPeriod;
use App\Domain\Payroll\Models\PayrollRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PayrollRun> */
class PayrollRunFactory extends Factory
{
    protected $model = PayrollRun::class;

    public function definition(): array
    {
        return [
            'period_id' => PayrollPeriod::factory(),
            'type' => PayrollRunType::REGULAR,
            'status' => PayrollRunStatus::DRAFT,
            'progress' => 0,
        ];
    }
}
