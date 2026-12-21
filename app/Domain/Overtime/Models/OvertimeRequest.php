<?php

declare(strict_types=1);

namespace App\Domain\Overtime\Models;

use App\Domain\Employee\Models\Employee;
use App\Domain\Overtime\Enums\OvertimeRequestStatus;
use App\Models\Concerns\HasPublicId;
use Database\Factories\Overtime\OvertimeRequestFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(OvertimeRequestFactory::class)]
class OvertimeRequest extends Model
{
    /** @use HasFactory<OvertimeRequestFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['employee_id', 'date', 'planned_start', 'planned_end', 'actual_minutes', 'reason', 'is_holiday', 'status'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'planned_start' => 'immutable_datetime',
            'planned_end' => 'immutable_datetime',
            'actual_minutes' => 'integer',
            'is_holiday' => 'boolean',
            'status' => OvertimeRequestStatus::class,
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
