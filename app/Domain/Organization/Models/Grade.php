<?php

declare(strict_types=1);

namespace App\Domain\Organization\Models;

use Database\Factories\Organization\GradeFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(GradeFactory::class)]
class Grade extends Model
{
    /** @use HasFactory<GradeFactory> */
    use HasFactory;

    protected $fillable = ['code', 'name', 'tukin_base_amount'];

    protected function casts(): array
    {
        return ['tukin_base_amount' => 'integer'];
    }

    /** @return HasMany<Position, $this> */
    public function positions(): HasMany
    {
        return $this->hasMany(Position::class);
    }
}
