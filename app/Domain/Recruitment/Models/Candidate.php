<?php

declare(strict_types=1);

namespace App\Domain\Recruitment\Models;

use Database\Factories\Recruitment\CandidateFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(CandidateFactory::class)]
class Candidate extends Model
{
    /** @use HasFactory<CandidateFactory> */
    use HasFactory;

    protected $fillable = ['name', 'email', 'phone', 'cv_path', 'consent_at', 'retention_until'];

    protected function casts(): array
    {
        return [
            'consent_at' => 'immutable_datetime',
            'retention_until' => 'immutable_date',
        ];
    }

    /** @return HasMany<JobApplication, $this> */
    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }
}
