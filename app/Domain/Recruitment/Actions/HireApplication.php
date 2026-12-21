<?php

declare(strict_types=1);

namespace App\Domain\Recruitment\Actions;

use App\Domain\Employee\Models\Employee;
use App\Domain\Recruitment\Enums\ApplicationStage;
use App\Domain\Recruitment\Enums\ApplicationStatus;
use App\Domain\Recruitment\Models\JobApplication;
use App\Domain\Recruitment\Models\OnboardingTask;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * HIRED → karyawan ACTIVE (data minimal) + checklist onboarding default, satu transaksi (FR-REC-04).
 * shortcut: penempatan jabatan/gaji tidak dibuat di sini; HR melengkapinya lewat modul Karyawan (mutasi/gaji).
 */
class HireApplication
{
    /** @param array{join_date: string, employment_type: string, employee_number: string} $data */
    public function handle(JobApplication $application, User $actor, array $data): Employee
    {
        return DB::transaction(function () use ($application, $actor, $data) {
            $application = JobApplication::query()->with('candidate')->lockForUpdate()->findOrFail($application->id);
            if ($application->status !== ApplicationStatus::ACTIVE || $application->stage !== ApplicationStage::OFFERING) {
                throw DomainError::conflict('APPLICATION_NOT_OFFERED', __('Hanya lamaran tahap penawaran yang masih aktif yang dapat di-HIRED.'));
            }
            $candidate = $application->candidate;
            $employee = Employee::query()->create([
                'employee_number' => $data['employee_number'], 'full_name' => $candidate->name, 'phone' => $candidate->phone,
                'employment_type' => $data['employment_type'], 'join_date' => $data['join_date'], 'status' => 'ACTIVE',
            ]);
            $application->forceFill(['status' => ApplicationStatus::HIRED])->save();

            $join = CarbonImmutable::parse($data['join_date']);
            foreach (config('hcms.recruitment.onboarding_tasks') as [$title, $days]) {
                OnboardingTask::query()->create(['employee_id' => $employee->id, 'title' => $title, 'due_date' => $join->addDays($days)->toDateString()]);
            }
            activity()->performedOn($application)->causedBy($actor)->event('stage')
                ->withProperties(['from' => ApplicationStage::OFFERING->value, 'to' => 'HIRED'])->log('stage');

            return $employee;
        });
    }
}
