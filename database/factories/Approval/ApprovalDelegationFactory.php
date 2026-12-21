<?php

namespace Database\Factories\Approval;

use App\Domain\Approval\Models\ApprovalDelegation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ApprovalDelegation> */
class ApprovalDelegationFactory extends Factory
{
    protected $model = ApprovalDelegation::class;

    public function definition(): array
    {
        return [
            'delegator_id' => User::factory(),
            'delegatee_id' => User::factory(),
            'request_type' => null,
            'start_date' => '2027-01-01',
            'end_date' => '2027-01-07',
        ];
    }
}
