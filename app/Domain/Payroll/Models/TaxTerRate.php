<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Models;

use App\Domain\Payroll\Enums\TaxTerCategory;
use Database\Factories\Payroll\TaxTerRateFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(TaxTerRateFactory::class)]
class TaxTerRate extends Model
{
    /** @use HasFactory<TaxTerRateFactory> */
    use HasFactory;

    protected $fillable = ['category', 'min_income', 'max_income', 'rate', 'effective_from'];

    protected function casts(): array
    {
        return [
            'category' => TaxTerCategory::class,
            'min_income' => 'integer',
            'max_income' => 'integer',
            'rate' => 'decimal:4',
            'effective_from' => 'immutable_date',
        ];
    }
}
