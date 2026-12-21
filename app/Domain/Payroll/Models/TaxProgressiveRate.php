<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Models;

use Database\Factories\Payroll\TaxProgressiveRateFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(TaxProgressiveRateFactory::class)]
class TaxProgressiveRate extends Model
{
    /** @use HasFactory<TaxProgressiveRateFactory> */
    use HasFactory;

    protected $fillable = ['min_pkp', 'max_pkp', 'rate', 'effective_from'];

    protected function casts(): array
    {
        return [
            'min_pkp' => 'integer',
            'max_pkp' => 'integer',
            'rate' => 'decimal:4',
            'effective_from' => 'immutable_date',
        ];
    }
}
