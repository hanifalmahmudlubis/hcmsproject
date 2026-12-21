<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Models;

use Database\Factories\Payroll\PayrollSettingFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(PayrollSettingFactory::class)]
class PayrollSetting extends Model
{
    /** @use HasFactory<PayrollSettingFactory> */
    use HasFactory;

    protected $fillable = ['key', 'value', 'effective_from'];

    protected function casts(): array
    {
        return [
            'value' => 'array',
            'effective_from' => 'immutable_date',
        ];
    }
}
