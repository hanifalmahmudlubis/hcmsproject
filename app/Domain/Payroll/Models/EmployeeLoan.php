<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Models;

use App\Domain\Employee\Models\Employee;
use App\Models\Concerns\HasPublicId;
use Database\Factories\Payroll\EmployeeLoanFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(EmployeeLoanFactory::class)]
class EmployeeLoan extends Model
{
    /** @use HasFactory<EmployeeLoanFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['employee_id', 'principal', 'installment', 'remaining', 'start_period_id'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'principal' => 'integer',
            'installment' => 'integer',
            'remaining' => 'integer',
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<PayrollPeriod, $this> */
    public function startPeriod(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'start_period_id');
    }
}
