<?php

declare(strict_types=1);

namespace App\Domain\Announcement\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\User;
use Database\Factories\Announcement\AnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UseFactory(AnnouncementFactory::class)]
class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory, HasPublicId, SoftDeletes;

    protected $fillable = ['title', 'body_html', 'audience', 'is_pinned', 'publish_at', 'expire_at', 'created_by'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'audience' => 'array',
            'is_pinned' => 'boolean',
            'publish_at' => 'immutable_datetime',
            'expire_at' => 'immutable_datetime',
        ];
    }

    /**
     * Sedang tayang; pin dulu, lalu terbaru.
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $now = now();
        $query->where(fn ($q) => $q->whereNull('publish_at')->orWhere('publish_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('expire_at')->orWhere('expire_at', '>', $now))
            ->orderByDesc('is_pinned')->orderByDesc('publish_at')->orderByDesc('id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<AnnouncementRead, $this> */
    public function reads(): HasMany
    {
        return $this->hasMany(AnnouncementRead::class);
    }
}
