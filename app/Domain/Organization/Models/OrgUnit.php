<?php

declare(strict_types=1);

namespace App\Domain\Organization\Models;

use Database\Factories\Organization\OrgUnitFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UseFactory(OrgUnitFactory::class)]
class OrgUnit extends Model
{
    /** @use HasFactory<OrgUnitFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = ['parent_id', 'code', 'name', 'level_name', 'head_position_id', 'effective_from', 'effective_to'];

    protected function casts(): array
    {
        return ['effective_from' => 'immutable_date', 'effective_to' => 'immutable_date'];
    }

    /** @return BelongsTo<OrgUnit, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<OrgUnit, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return HasMany<Position, $this> */
    public function positions(): HasMany
    {
        return $this->hasMany(Position::class);
    }

    /** @return BelongsTo<Position, $this> */
    public function headPosition(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'head_position_id');
    }
}
