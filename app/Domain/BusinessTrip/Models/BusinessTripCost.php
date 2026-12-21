<?php

declare(strict_types=1);

namespace App\Domain\BusinessTrip\Models;

use App\Domain\BusinessTrip\Enums\BusinessTripCostCategory;
use Database\Factories\BusinessTrip\BusinessTripCostFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(BusinessTripCostFactory::class)]
class BusinessTripCost extends Model
{
    /** @use HasFactory<BusinessTripCostFactory> */
    use HasFactory;

    protected $fillable = ['business_trip_id', 'category', 'planned_amount', 'actual_amount', 'receipt_path'];

    protected function casts(): array
    {
        return [
            'category' => BusinessTripCostCategory::class,
            'planned_amount' => 'integer',
            'actual_amount' => 'integer',
        ];
    }

    /** @return BelongsTo<BusinessTrip, $this> */
    public function businessTrip(): BelongsTo
    {
        return $this->belongsTo(BusinessTrip::class);
    }
}
