<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Models;

use App\Domain\Employee\Models\Employee;
use App\Models\Concerns\HasPublicId;
use App\Models\User;
use Database\Factories\Payroll\PayrollAdjustmentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(PayrollAdjustmentFactory::class)]
class PayrollAdjustment extends Model
{
    /** @use HasFactory<PayrollAdjustmentFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['employee_id', 'target_period_id', 'component_id', 'amount', 'reason', 'created_by'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<PayrollPeriod, $this> */
    public function targetPeriod(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'target_period_id');
    }

    /** @return BelongsTo<PayrollComponent, $this> */
    public function component(): BelongsTo
    {
        return $this->belongsTo(PayrollComponent::class, 'component_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
