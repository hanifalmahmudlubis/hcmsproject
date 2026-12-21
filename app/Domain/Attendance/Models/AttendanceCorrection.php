<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Models;

use App\Domain\Attendance\Enums\CorrectionStatus;
use App\Domain\Employee\Models\Employee;
use App\Models\Concerns\HasPublicId;
use Database\Factories\Attendance\AttendanceCorrectionFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(AttendanceCorrectionFactory::class)]
class AttendanceCorrection extends Model
{
    /** @use HasFactory<AttendanceCorrectionFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['employee_id', 'attendance_id', 'date', 'requested_in', 'requested_out', 'reason', 'status'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'requested_in' => 'immutable_datetime',
            'requested_out' => 'immutable_datetime',
            'status' => CorrectionStatus::class,
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<Attendance, $this> */
    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }
}
