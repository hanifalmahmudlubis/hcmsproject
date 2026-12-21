<?php

declare(strict_types=1);

namespace App\Domain\Leave\Models;

use App\Models\Concerns\HasPublicId;
use Database\Factories\Leave\LeaveTypeFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UseFactory(LeaveTypeFactory::class)]
class LeaveType extends Model
{
    /** @use HasFactory<LeaveTypeFactory> */
    use HasFactory, HasPublicId, SoftDeletes;

    protected $fillable = [
        'code', 'name', 'annual_quota', 'deducts_balance', 'requires_attachment_after_days',
        'is_paid', 'max_days_per_request',
    ];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'annual_quota' => 'integer',
            'deducts_balance' => 'boolean',
            'requires_attachment_after_days' => 'integer',
            'is_paid' => 'boolean',
            'max_days_per_request' => 'integer',
        ];
    }

    /** @return HasMany<LeaveBalance, $this> */
    public function balances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    /** @return HasMany<LeaveRequest, $this> */
    public function requests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }
}
