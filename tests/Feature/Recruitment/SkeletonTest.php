<?php

use App\Domain\Recruitment\Models\Candidate;
use App\Domain\Recruitment\Models\JobApplication;
use App\Domain\Recruitment\Models\JobPosting;
use App\Domain\Recruitment\Models\JobRequisition;
use App\Domain\Recruitment\Models\OnboardingTask;

it('creates recruitment models from factories', function () {
    expect(JobRequisition::factory()->create()->exists)->toBeTrue();
    expect(JobPosting::factory()->create()->exists)->toBeTrue();
    expect(Candidate::factory()->create()->exists)->toBeTrue();
    expect(JobApplication::factory()->create()->exists)->toBeTrue();
    expect(OnboardingTask::factory()->create()->exists)->toBeTrue();
});
