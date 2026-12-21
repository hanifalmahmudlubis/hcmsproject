<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Models;

use Database\Factories\Attendance\WorkLocationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(WorkLocationFactory::class)]
class WorkLocation extends Model
{
    /** @use HasFactory<WorkLocationFactory> */
    use HasFactory;

    protected $fillable = ['name', 'latitude', 'longitude', 'radius_m', 'timezone', 'is_active'];

    protected function casts(): array
    {
        return ['latitude' => 'decimal:6', 'longitude' => 'decimal:6', 'radius_m' => 'integer', 'is_active' => 'boolean'];
    }
}
