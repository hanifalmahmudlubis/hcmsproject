<?php

declare(strict_types=1);

namespace App\Domain\Training\Models;

use App\Domain\Training\Enums\TrainingType;
use App\Models\Concerns\HasPublicId;
use Database\Factories\Training\TrainingFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(TrainingFactory::class)]
class Training extends Model
{
    /** @use HasFactory<TrainingFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['title', 'provider', 'type', 'start_date', 'end_date', 'quota', 'cost'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'type' => TrainingType::class,
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'quota' => 'integer',
            'cost' => 'integer',
        ];
    }

    /** @return HasMany<TrainingParticipant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(TrainingParticipant::class);
    }

    /** Peserta yang memegang kursi (bukan ditolak/dibatalkan). @return HasMany<TrainingParticipant, $this> */
    public function activeParticipants(): HasMany
    {
        return $this->participants()->whereNotIn('status', ['REJECTED', 'CANCELLED']);
    }
}
