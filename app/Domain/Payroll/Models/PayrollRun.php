<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Models;

use App\Domain\Payroll\Enums\PayrollRunStatus;
use App\Domain\Payroll\Enums\PayrollRunType;
use App\Models\Concerns\HasPublicId;
use App\Models\User;
use Database\Factories\Payroll\PayrollRunFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(PayrollRunFactory::class)]
class PayrollRun extends Model
{
    /** @use HasFactory<PayrollRunFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['period_id', 'type', 'status', 'calculated_at', 'locked_by', 'locked_at', 'published_at', 'progress'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'type' => PayrollRunType::class,
            'status' => PayrollRunStatus::class,
            'calculated_at' => 'immutable_datetime',
            'locked_at' => 'immutable_datetime',
            'published_at' => 'immutable_datetime',
            'progress' => 'integer',
        ];
    }

    /** @return BelongsTo<PayrollPeriod, $this> */
    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'period_id');
    }

    /** @return BelongsTo<User, $this> */
    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    /** @return HasMany<PayrollItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class, 'run_id');
    }
}
