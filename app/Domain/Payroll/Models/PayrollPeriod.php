<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Models;

use App\Models\Concerns\HasPublicId;
use Database\Factories\Payroll\PayrollPeriodFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(PayrollPeriodFactory::class)]
class PayrollPeriod extends Model
{
    /** @use HasFactory<PayrollPeriodFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['year', 'month', 'start_date', 'end_date', 'cutoff_start', 'cutoff_end'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'cutoff_start' => 'immutable_date',
            'cutoff_end' => 'immutable_date',
        ];
    }

    /** @return HasMany<PayrollRun, $this> */
    public function runs(): HasMany
    {
        return $this->hasMany(PayrollRun::class, 'period_id');
    }
}
