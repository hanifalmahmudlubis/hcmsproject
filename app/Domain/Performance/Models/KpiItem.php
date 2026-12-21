<?php

declare(strict_types=1);

namespace App\Domain\Performance\Models;

use App\Domain\Performance\Enums\KpiPolarity;
use Database\Factories\Performance\KpiItemFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(KpiItemFactory::class)]
class KpiItem extends Model
{
    /** @use HasFactory<KpiItemFactory> */
    use HasFactory;

    protected $fillable = ['review_id', 'name', 'weight', 'target', 'actual', 'unit', 'polarity', 'score'];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:4',
            'target' => 'decimal:2',
            'actual' => 'decimal:2',
            'polarity' => KpiPolarity::class,
            'score' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<PerformanceReview, $this> */
    public function review(): BelongsTo
    {
        return $this->belongsTo(PerformanceReview::class, 'review_id');
    }
}
