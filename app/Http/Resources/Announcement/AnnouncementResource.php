<?php

declare(strict_types=1);

namespace App\Http\Resources\Announcement;

use App\Domain\Announcement\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Announcement */
class AnnouncementResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'title' => $this->title,
            'body_html' => $this->body_html, // sudah disanitasi saat disimpan
            'audience' => $this->audience,
            'is_pinned' => $this->is_pinned,
            'publish_at' => $this->publish_at?->toIso8601String(),
            'expire_at' => $this->expire_at?->toIso8601String(),
            'is_read' => $this->when(isset($this->is_read), fn () => (bool) $this->is_read),
            'reads_count' => $this->whenCounted('reads'),
        ];
    }
}
