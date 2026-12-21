<?php

namespace Database\Factories\Announcement;

use App\Domain\Announcement\Models\Announcement;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Announcement> */
class AnnouncementFactory extends Factory
{
    protected $model = Announcement::class;

    public function definition(): array
    {
        return [
            'title' => fake('id_ID')->sentence(4),
            'body_html' => '<p>'.e(fake('id_ID')->paragraph()).'</p>',
            'audience' => null,
            'is_pinned' => false,
            'publish_at' => now(),
        ];
    }
}
