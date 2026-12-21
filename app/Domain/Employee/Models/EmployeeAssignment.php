<?php

declare(strict_types=1);

namespace App\Domain\Employee\Models;

use App\Domain\Organization\Enums\AssignmentType;
use App\Domain\Organization\Models\Position;
use Database\Factories\Employee\EmployeeAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(EmployeeAssignmentFactory::class)]
class EmployeeAssignment extends Model
{
    /** @use HasFactory<EmployeeAssignmentFactory> */
    use HasFactory;

    protected $fillable = ['employee_id', 'position_id', 'type', 'is_primary', 'effective_from', 'effective_to', 'sk_document_id'];

    protected function casts(): array
    {
        return [
            'type' => AssignmentType::class,
            'is_primary' => 'boolean',
            'effective_from' => 'immutable_date',
            'effective_to' => 'immutable_date',
        ];
    }

    /**
     * Penugasan yang berlaku pada tanggal tertentu.
     *
     * @param  Builder<EmployeeAssignment>  $query
     */
    public function scopeActiveOn(Builder $query, \DateTimeInterface|string $date): void
    {
        $query->where('effective_from', '<=', $date)
            ->where(fn (Builder $q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $date));
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<Position, $this> */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }
}
