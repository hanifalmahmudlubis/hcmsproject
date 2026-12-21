<?php

declare(strict_types=1);

namespace App\Domain\BusinessTrip\Models;

use App\Domain\Approval\Models\ApprovalRequest;
use App\Domain\BusinessTrip\Enums\BusinessTripStatus;
use App\Domain\Employee\Models\Employee;
use App\Models\Concerns\HasPublicId;
use Database\Factories\BusinessTrip\BusinessTripFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

#[UseFactory(BusinessTripFactory::class)]
class BusinessTrip extends Model
{
    /** @use HasFactory<BusinessTripFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = [
        'requester_id', 'destination', 'is_overseas', 'purpose', 'depart_date', 'return_date',
        'total_budget', 'advance_amount', 'realized_amount', 'status',
    ];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'is_overseas' => 'boolean',
            'depart_date' => 'immutable_date',
            'return_date' => 'immutable_date',
            'total_budget' => 'integer',
            'advance_amount' => 'integer',
            'realized_amount' => 'integer',
            'status' => BusinessTripStatus::class,
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'requester_id');
    }

    /** @return BelongsToMany<Employee, $this> */
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'business_trip_participants');
    }

    /** @return HasMany<BusinessTripCost, $this> */
    public function costs(): HasMany
    {
        return $this->hasMany(BusinessTripCost::class);
    }

    /** @return MorphOne<ApprovalRequest, $this> */
    public function approvalRequest(): MorphOne
    {
        return $this->morphOne(ApprovalRequest::class, 'approvable');
    }
}
