<?php

declare(strict_types=1);

namespace App\Domain\Performance\Models;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Enums\PerformanceCategory;
use App\Domain\Performance\Enums\PerformanceReviewStatus;
use App\Models\Concerns\HasPublicId;
use Database\Factories\Performance\PerformanceReviewFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(PerformanceReviewFactory::class)]
class PerformanceReview extends Model
{
    /** @use HasFactory<PerformanceReviewFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['period_id', 'employee_id', 'reviewer_id', 'self_score', 'manager_score', 'final_score', 'category', 'status'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'self_score' => 'decimal:2',
            'manager_score' => 'decimal:2',
            'final_score' => 'decimal:2',
            'category' => PerformanceCategory::class,
            'status' => PerformanceReviewStatus::class,
        ];
    }

    /** @return BelongsTo<PerformancePeriod, $this> */
    public function period(): BelongsTo
    {
        return $this->belongsTo(PerformancePeriod::class, 'period_id');
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<Employee, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'reviewer_id');
    }

    /** @return HasMany<KpiItem, $this> */
    public function kpiItems(): HasMany
    {
        return $this->hasMany(KpiItem::class, 'review_id');
    }
}
