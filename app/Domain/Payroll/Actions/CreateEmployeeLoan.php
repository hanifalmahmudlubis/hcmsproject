<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Actions;

use App\Domain\Employee\Models\Employee;
use App\Domain\Payroll\Models\EmployeeLoan;
use App\Domain\Payroll\Models\PayrollPeriod;
use App\Models\User;
use App\Support\Exceptions\DomainError;

/** Pinjaman karyawan; cicilan dipotong saat run dihitung, sisa berkurang saat run dikunci. */
class CreateEmployeeLoan
{
    /** @param array{employee_id: string, principal: int, installment: int, start_period_id: string} $data */
    public function handle(array $data, User $actor): EmployeeLoan
    {
        $loan = EmployeeLoan::query()->create([
            'employee_id' => $this->targetEmployeeId($data['employee_id'], $actor),
            'principal' => $data['principal'],
            'installment' => $data['installment'],
            'remaining' => $data['principal'],
            'start_period_id' => PayrollPeriod::query()->where('public_id', $data['start_period_id'])->value('id'),
        ]);
        activity()->performedOn($loan)->causedBy($actor)->event('payroll.loan_created')
            ->withProperties(['principal' => $loan->principal, 'installment' => $loan->installment])->log('payroll.loan_created');

        return $loan;
    }

    private function targetEmployeeId(string $publicId, User $actor): int
    {
        $employee = Employee::query()->where('public_id', $publicId)->firstOrFail(['id', 'user_id']);
        if ($employee->user_id === $actor->id) {
            throw new DomainError('PAYROLL_SELF_ENTRY', __('Anda tidak dapat membuat entri payroll untuk diri sendiri.'), 403);
        }

        return $employee->id;
    }
}
