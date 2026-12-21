<?php

declare(strict_types=1);

namespace App\Domain\Employee\Models;

use Database\Factories\Employee\EmployeeSalaryFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(EmployeeSalaryFactory::class)]
class EmployeeSalary extends Model
{
    /** @use HasFactory<EmployeeSalaryFactory> */
    use HasFactory;

    protected $fillable = ['employee_id', 'basic_salary', 'effective_from', 'reason'];

    protected function casts(): array
    {
        return ['basic_salary' => 'integer', 'effective_from' => 'immutable_date'];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
