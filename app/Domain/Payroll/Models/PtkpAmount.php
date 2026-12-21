<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Models;

use App\Domain\Employee\Enums\PtkpStatus;
use Database\Factories\Payroll\PtkpAmountFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(PtkpAmountFactory::class)]
class PtkpAmount extends Model
{
    /** @use HasFactory<PtkpAmountFactory> */
    use HasFactory;

    protected $fillable = ['status', 'amount', 'effective_from'];

    protected function casts(): array
    {
        return [
            'status' => PtkpStatus::class,
            'amount' => 'integer',
            'effective_from' => 'immutable_date',
        ];
    }
}
