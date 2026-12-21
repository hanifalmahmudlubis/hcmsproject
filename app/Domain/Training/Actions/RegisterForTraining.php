<?php

declare(strict_types=1);

namespace App\Domain\Training\Actions;

use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Employee\Models\Employee;
use App\Domain\Training\Enums\ParticipantStatus as St;
use App\Domain\Training\Models\Training;
use App\Domain\Training\Models\TrainingParticipant;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Illuminate\Support\Facades\DB;

/** Daftar pelatihan (FR-TRN-02): kuota dihormati dengan lock baris pelatihan; penuh → 409. */
class RegisterForTraining
{
    public function __construct(private readonly ApprovalService $approvals) {}

    public function handle(Training $training, Employee $employee, User $actor): TrainingParticipant
    {
        return DB::transaction(function () use ($training, $employee, $actor) {
            $locked = Training::query()->whereKey($training->id)->lockForUpdate()->firstOrFail();
            if ($locked->end_date->lt(today(config('hcms.display_timezone')))) {
                throw new DomainError('TRAINING_ENDED', __('Pelatihan sudah berakhir.'), 422);
            }
            if ($locked->participants()->where('employee_id', $employee->id)->exists()) {
                throw DomainError::conflict('ALREADY_REGISTERED', __('Anda sudah terdaftar atau pernah mendaftar pelatihan ini.'));
            }
            if ($locked->quota !== null && self::taken($locked) >= $locked->quota) {
                throw DomainError::conflict('TRAINING_FULL', __('Kuota pelatihan sudah penuh.'));
            }
            $participant = TrainingParticipant::query()->create(['training_id' => $locked->id, 'employee_id' => $employee->id, 'status' => St::PENDING]);
            $this->approvals->start($participant, $actor);

            return $participant;
        });
    }

    /** Kursi terpakai: semua pendaftaran selain yang ditolak/dibatalkan. */
    public static function taken(Training $training): int
    {
        return $training->participants()->whereNotIn('status', [St::REJECTED->value, St::CANCELLED->value])->count();
    }
}
