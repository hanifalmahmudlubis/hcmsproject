<?php

declare(strict_types=1);

namespace App\Domain\BusinessTrip\Models;

use App\Domain\Approval\Contracts\Approvable;
use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Domain\Approval\Models\ApprovalRequest;
use App\Domain\Attendance\Services\DailyStatusCalculator;
use App\Domain\BusinessTrip\Enums\BusinessTripStatus;
use App\Domain\Employee\Models\Employee;
use App\Models\Concerns\HasPublicId;
use Carbon\CarbonPeriod;
use Database\Factories\BusinessTrip\BusinessTripFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

#[UseFactory(BusinessTripFactory::class)]
/** Perjalanan dinas (FR-BT). Status dicerminkan ApprovalService; COMPLETED diset saat realisasi. Peserta mencakup pemohon. */
class BusinessTrip extends Model implements Approvable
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
    public function employee(): BelongsTo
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

    public function approvalRequestType(): ApprovalRequestType
    {
        return ApprovalRequestType::BUSINESS_TRIP;
    }

    public function requester(): Employee
    {
        return $this->employee;
    }

    /** total_amount = anggaran (docs/04 §8); is_overseas memicu BOD. */
    public function approvalContext(): array
    {
        return ['total_amount' => $this->total_budget, 'is_overseas' => $this->is_overseas];
    }

    public function onApproved(): void
    {
        $this->status = BusinessTripStatus::APPROVED; // hook jalan sebelum mirror; recompute harus melihat APPROVED
        $this->saveQuietly();
        $this->recomputeDays();
    }

    public function onRejected(): void {}

    /** Hook dipanggil sebelum mirror: CANCEL_PENDING = dinas yang sudah disetujui dibatalkan → hari dinas dihitung ulang. */
    public function onCancelled(): void
    {
        if ($this->status === BusinessTripStatus::CANCEL_PENDING) {
            $this->status = BusinessTripStatus::CANCELLED;
            $this->saveQuietly();
            $this->recomputeDays();
        }
    }

    private function recomputeDays(): void
    {
        $calc = app(DailyStatusCalculator::class);
        foreach ($this->participants()->get() as $employee) {
            foreach (CarbonPeriod::create($this->depart_date, $this->return_date) as $day) {
                $calc->recompute($employee, $day->toDateString());
            }
        }
    }
}
