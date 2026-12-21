<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Models;

use Database\Factories\Attendance\WorkScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(WorkScheduleFactory::class)]
class WorkSchedule extends Model
{
    /** @use HasFactory<WorkScheduleFactory> */
    use HasFactory;

    protected $fillable = ['name', 'work_days', 'start_time', 'end_time', 'late_tolerance_min'];

    protected function casts(): array
    {
        return ['work_days' => 'array', 'late_tolerance_min' => 'integer'];
    }
}
