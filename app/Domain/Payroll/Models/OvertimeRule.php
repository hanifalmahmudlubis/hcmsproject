<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Models;

use App\Domain\Payroll\Enums\OvertimeDayType;
use Database\Factories\Payroll\OvertimeRuleFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(OvertimeRuleFactory::class)]
class OvertimeRule extends Model
{
    /** @use HasFactory<OvertimeRuleFactory> */
    use HasFactory;

    protected $fillable = ['day_type', 'hour_from', 'hour_to', 'multiplier', 'effective_from'];

    protected function casts(): array
    {
        return [
            'day_type' => OvertimeDayType::class,
            'hour_from' => 'integer',
            'hour_to' => 'integer',
            'multiplier' => 'decimal:2',
            'effective_from' => 'immutable_date',
        ];
    }
}
