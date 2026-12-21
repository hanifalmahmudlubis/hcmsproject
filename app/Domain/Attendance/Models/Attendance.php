<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Models;

use App\Domain\Attendance\Enums\AttendanceSource;
use App\Domain\Attendance\Enums\AttendanceStatus;
use App\Domain\Attendance\Enums\LocationStatus;
use App\Domain\Employee\Models\Employee;
use App\Models\Concerns\HasPublicId;
use Database\Factories\Attendance\AttendanceFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(AttendanceFactory::class)]
class Attendance extends Model
{
    /** @use HasFactory<AttendanceFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = [
        'employee_id', 'work_location_id', 'date', 'check_in_at', 'check_out_at',
        'check_in_lat', 'check_in_lng', 'check_in_accuracy', 'check_in_distance_m',
        'check_out_lat', 'check_out_lng', 'check_out_accuracy', 'check_out_distance_m',
        'location_status', 'check_in_photo_path', 'check_out_photo_path', 'status',
        'late_minutes', 'early_leave_minutes', 'notes', 'source',
    ];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'check_in_at' => 'immutable_datetime',
            'check_out_at' => 'immutable_datetime',
            'check_in_lat' => 'decimal:6',
            'check_in_lng' => 'decimal:6',
            'check_in_accuracy' => 'decimal:2',
            'check_in_distance_m' => 'integer',
            'check_out_lat' => 'decimal:6',
            'check_out_lng' => 'decimal:6',
            'check_out_accuracy' => 'decimal:2',
            'check_out_distance_m' => 'integer',
            'location_status' => LocationStatus::class,
            'status' => AttendanceStatus::class,
            'late_minutes' => 'integer',
            'early_leave_minutes' => 'integer',
            'source' => AttendanceSource::class,
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<WorkLocation, $this> */
    public function workLocation(): BelongsTo
    {
        return $this->belongsTo(WorkLocation::class);
    }

    /** Zona tampilan: lokasi absen → lokasi karyawan → default (rules/attendance.md: tanggal menurut lokasi kerja). */
    public function displayTimezone(): string
    {
        return $this->workLocation?->timezone ?? self::timezoneFor($this->employee);
    }

    public static function timezoneFor(?Employee $employee): string
    {
        return $employee?->workLocation?->timezone ?? config('hcms.display_timezone');
    }

    /** @return HasMany<AttendanceCorrection, $this> */
    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }
}
