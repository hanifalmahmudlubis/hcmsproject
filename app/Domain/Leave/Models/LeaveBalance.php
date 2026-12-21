<?php

declare(strict_types=1);

namespace App\Domain\Leave\Models;

use App\Domain\Employee\Models\Employee;
use Database\Factories\Leave\LeaveBalanceFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(LeaveBalanceFactory::class)]
class LeaveBalance extends Model
{
    /** @use HasFactory<LeaveBalanceFactory> */
    use HasFactory;

    protected $fillable = ['employee_id', 'leave_type_id', 'year', 'entitled', 'carried_over', 'used', 'reserved', 'expires_at'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'entitled' => 'integer',
            'carried_over' => 'integer',
            'used' => 'integer',
            'reserved' => 'integer',
            'expires_at' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<LeaveType, $this> */
    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }
}
