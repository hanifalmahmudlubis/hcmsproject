<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Models;

use Database\Factories\Payroll\PayrollItemLineFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(PayrollItemLineFactory::class)]
class PayrollItemLine extends Model
{
    /** @use HasFactory<PayrollItemLineFactory> */
    use HasFactory;

    protected $fillable = ['payroll_item_id', 'component_id', 'amount', 'quantity', 'note'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'quantity' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<PayrollItem, $this> */
    public function payrollItem(): BelongsTo
    {
        return $this->belongsTo(PayrollItem::class);
    }

    /** @return BelongsTo<PayrollComponent, $this> */
    public function component(): BelongsTo
    {
        return $this->belongsTo(PayrollComponent::class, 'component_id');
    }
}
