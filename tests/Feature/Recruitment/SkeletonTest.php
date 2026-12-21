<?php

use App\Domain\Recruitment\Models\Candidate;
use App\Domain\Recruitment\Models\JobApplication;
use App\Domain\Recruitment\Models\JobPosting;
use App\Domain\Recruitment\Models\JobRequisition;
use App\Domain\Recruitment\Models\OnboardingTask;
use Laravel\Sanctum\Sanctum;

// Kerangka Tahap 1 (Recruitment): halaman stub & endpoint 501 + otorisasi.
dataset('recruitment guarded pages', [
    'job-requisitions.index' => ['job-requisitions.index', []],
    'job-requisitions.create' => ['job-requisitions.create', []],
    'job-requisitions.show' => ['job-requisitions.show', ['jobRequisition' => '00000000-0000-0000-0000-000000000000']],
    'job-postings.index' => ['job-postings.index', []],
    'job-postings.create' => ['job-postings.create', []],
    'job-postings.show' => ['job-postings.show', ['jobPosting' => '00000000-0000-0000-0000-000000000000']],
    'applications.index' => ['applications.index', []],
    'applications.show' => ['applications.show', ['application' => '00000000-0000-0000-0000-000000000000']],
]);

it('opens guarded recruitment pages for hr_recruiter', function (string $name, array $params) {
    $this->actingAs(userWithRole('hr_recruiter'))->get(route($name, $params))->assertOk()->assertSee('Dalam pengembangan');
})->with('recruitment guarded pages');

it('forbids guarded recruitment pages for a plain employee', function (string $name, array $params) {
    $this->actingAs(userWithRole())->get(route($name, $params))->assertForbidden();
})->with('recruitment guarded pages');

dataset('recruitment guarded endpoints', [
    'GET /job-requisitions' => ['get', '/job-requisitions'],
    'POST /job-requisitions' => ['post', '/job-requisitions'],
    'GET /job-requisitions/X' => ['get', '/job-requisitions/00000000-0000-0000-0000-000000000000'],
    'PATCH /job-requisitions/X' => ['patch', '/job-requisitions/00000000-0000-0000-0000-000000000000'],
    'GET /job-postings' => ['get', '/job-postings'],
    'POST /job-postings' => ['post', '/job-postings'],
    'GET /job-postings/X' => ['get', '/job-postings/00000000-0000-0000-0000-000000000000'],
    'PATCH /job-postings/X' => ['patch', '/job-postings/00000000-0000-0000-0000-000000000000'],
    'GET /applications' => ['get', '/applications'],
    'GET /applications/X' => ['get', '/applications/00000000-0000-0000-0000-000000000000'],
    'POST /applications/X/stage' => ['post', '/applications/00000000-0000-0000-0000-000000000000/stage'],
    'POST /applications/X/hire' => ['post', '/applications/00000000-0000-0000-0000-000000000000/hire'],
]);

it('returns 501 on guarded recruitment endpoints for hr_recruiter', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole('hr_recruiter'));

    $this->json($method, '/api/v1'.$uri)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with('recruitment guarded endpoints');

it('forbids guarded recruitment endpoints for a plain employee', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole());

    $this->json($method, '/api/v1'.$uri)->assertForbidden();
})->with('recruitment guarded endpoints');

it('creates recruitment models from factories', function () {
    expect(JobRequisition::factory()->create()->exists)->toBeTrue();
    expect(JobPosting::factory()->create()->exists)->toBeTrue();
    expect(Candidate::factory()->create()->exists)->toBeTrue();
    expect(JobApplication::factory()->create()->exists)->toBeTrue();
    expect(OnboardingTask::factory()->create()->exists)->toBeTrue();
});
