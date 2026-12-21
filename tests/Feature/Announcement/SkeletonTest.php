<?php

use App\Domain\Announcement\Models\Announcement;
use App\Domain\Announcement\Models\AnnouncementRead;

it('creates announcement models from factories', function () {
    expect(Announcement::factory()->create()->exists)->toBeTrue();
    expect(AnnouncementRead::factory()->create()->exists)->toBeTrue();
});
