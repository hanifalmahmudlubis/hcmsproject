<?php

use App\Domain\Training\Models\Certification;
use App\Domain\Training\Models\Training;
use App\Domain\Training\Models\TrainingParticipant;

it('creates training models from factories', function () {
    expect(Training::factory()->create()->exists)->toBeTrue();
    expect(TrainingParticipant::factory()->create()->exists)->toBeTrue();
    expect(Certification::factory()->create()->exists)->toBeTrue();
});
