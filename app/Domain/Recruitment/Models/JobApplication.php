<?php

declare(strict_types=1);

namespace App\Domain\Recruitment\Models;

use App\Domain\Recruitment\Enums\ApplicationStage;
use App\Domain\Recruitment\Enums\ApplicationStatus;
use App\Models\Concerns\HasPublicId;
use Database\Factories\Recruitment\JobApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Activitylog\Models\Activity;

#[UseFactory(JobApplicationFactory::class)]
class JobApplication extends Model
{
    /** @use HasFactory<JobApplicationFactory> */
    use HasFactory, HasPublicId;

    protected $table = 'applications';

    protected $fillable = ['posting_id', 'candidate_id', 'stage', 'status', 'notes'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'stage' => ApplicationStage::class,
            'status' => ApplicationStatus::class,
        ];
    }

    /** @return BelongsTo<JobPosting, $this> */
    public function posting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class, 'posting_id');
    }

    /** @return BelongsTo<Candidate, $this> */
    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    /** Riwayat tahapan (event 'stage'). @return MorphMany<Activity, $this> */
    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject')->with('causer');
    }
}
