<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Models;

use App\Domain\Payroll\Enums\PayrollComponentKind;
use Database\Factories\Payroll\PayrollComponentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(PayrollComponentFactory::class)]
class PayrollComponent extends Model
{
    /** @use HasFactory<PayrollComponentFactory> */
    use HasFactory;

    protected $fillable = ['code', 'name', 'kind', 'is_taxable', 'calculator_class', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'kind' => PayrollComponentKind::class,
            'is_taxable' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
