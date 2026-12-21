<?php

declare(strict_types=1);

namespace App\Domain\Recruitment\Actions;

use App\Domain\Recruitment\Enums\ApplicationStage;
use App\Domain\Recruitment\Enums\ApplicationStatus;
use App\Domain\Recruitment\Models\JobApplication;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Illuminate\Support\Facades\DB;

/** Pindah tahap seleksi / tolak (FR-REC-04). Riwayat = activity log (event 'stage'). */
class MoveApplicationStage
{
    public const REJECT = 'REJECTED';

    public function handle(JobApplication $application, User $actor, string $stage, ?string $note = null): JobApplication
    {
        return DB::transaction(function () use ($application, $actor, $stage, $note) {
            $application = JobApplication::query()->lockForUpdate()->findOrFail($application->id);
            if ($application->status !== ApplicationStatus::ACTIVE) {
                throw DomainError::conflict('APPLICATION_CLOSED', __('Lamaran sudah ditutup.'));
            }
            $from = $application->stage->value;
            $reject = $stage === self::REJECT;
            $application->forceFill([
                'stage' => $reject ? $application->stage : ApplicationStage::from($stage),
                'status' => $reject ? ApplicationStatus::REJECTED : ApplicationStatus::ACTIVE,
                'notes' => $note ?? $application->notes,
            ])->save();
            activity()->performedOn($application)->causedBy($actor)->event('stage')
                ->withProperties(['from' => $from, 'to' => $stage, 'note' => $note])->log('stage');

            return $application;
        });
    }
}
