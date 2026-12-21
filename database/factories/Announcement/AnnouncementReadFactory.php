<?php

namespace Database\Factories\Announcement;

use App\Domain\Announcement\Models\Announcement;
use App\Domain\Announcement\Models\AnnouncementRead;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AnnouncementRead> */
class AnnouncementReadFactory extends Factory
{
    protected $model = AnnouncementRead::class;

    public function definition(): array
    {
        return [
            'announcement_id' => Announcement::factory(),
            'user_id' => User::factory(),
            'read_at' => now(),
        ];
    }
}
