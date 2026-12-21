<?php

declare(strict_types=1);

namespace App\Domain\Performance\Models;

use App\Domain\Performance\Enums\PerformancePeriodStatus;
use App\Models\Concerns\HasPublicId;
use Database\Factories\Performance\PerformancePeriodFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(PerformancePeriodFactory::class)]
class PerformancePeriod extends Model
{
    /** @use HasFactory<PerformancePeriodFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['name', 'start_date', 'end_date', 'status'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'status' => PerformancePeriodStatus::class,
        ];
    }

    /** @return HasMany<PerformanceReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(PerformanceReview::class, 'period_id');
    }
}
