<?php

declare(strict_types=1);

namespace App\Domain\Organization\Models;

use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Enums\BodLevel;
use Database\Factories\Organization\PositionFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UseFactory(PositionFactory::class)]
class Position extends Model
{
    /** @use HasFactory<PositionFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = ['org_unit_id', 'parent_position_id', 'grade_id', 'code', 'name', 'bod_level', 'is_structural', 'overtime_eligible'];

    protected function casts(): array
    {
        return ['bod_level' => BodLevel::class, 'is_structural' => 'boolean', 'overtime_eligible' => 'boolean'];
    }

    /** @return BelongsTo<OrgUnit, $this> */
    public function orgUnit(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class);
    }

    /** @return BelongsTo<Position, $this> */
    public function parentPosition(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_position_id');
    }

    /** @return HasMany<Position, $this> */
    public function childPositions(): HasMany
    {
        return $this->hasMany(self::class, 'parent_position_id');
    }

    /** @return BelongsTo<Grade, $this> */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    /** @return HasMany<EmployeeAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(EmployeeAssignment::class);
    }
}
