<?php

declare(strict_types=1);

namespace App\Domain\Recruitment\Models;

use App\Models\Concerns\HasPublicId;
use Database\Factories\Recruitment\JobPostingFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(JobPostingFactory::class)]
class JobPosting extends Model
{
    /** @use HasFactory<JobPostingFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['requisition_id', 'title', 'description', 'is_public', 'open_date', 'close_date'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'open_date' => 'immutable_date',
            'close_date' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<JobRequisition, $this> */
    public function requisition(): BelongsTo
    {
        return $this->belongsTo(JobRequisition::class, 'requisition_id');
    }

    /** @return HasMany<JobApplication, $this> */
    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'posting_id');
    }

    /** Lowongan publik yang sedang dibuka (tanggal lokal tampilan). @param Builder<self> $query */
    public function scopeOpenPublic(Builder $query): void
    {
        $today = now(config('hcms.display_timezone'))->toDateString();
        $query->where('is_public', true)->where('open_date', '<=', $today)
            ->where(fn ($q) => $q->whereNull('close_date')->orWhere('close_date', '>=', $today));
    }
}
