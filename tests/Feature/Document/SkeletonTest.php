<?php

use App\Domain\Document\Models\Document;

it('creates document models from factories', function () {
    expect(Document::factory()->create()->exists)->toBeTrue();
});
