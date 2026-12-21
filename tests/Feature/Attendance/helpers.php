<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Models\Position;
use App\Models\User;

/**
 * Struktur uji absensi: Kasi (manager) → Staf; Orang lain di cabang terpisah; HR tanpa jabatan.
 *
 * @return array<string, array{0: User, 1: Employee}>
 */
function attendanceTeam(): array
{
    $kasiPos = Position::factory()->structural(4)->create();
    $stafPos = Position::factory()->reportsTo($kasiPos)->create();
    $otherPos = Position::factory()->create();

    $make = function (?Position $pos, string ...$roles): array {
        $user = userWithRole(...$roles);
        $emp = Employee::factory()->withUser($user)->create();
        if ($pos) {
            EmployeeAssignment::factory()->create(['employee_id' => $emp->id, 'position_id' => $pos->id]);
        }

        return [$user, $emp];
    };

    return [
        'kasi' => $make($kasiPos, 'manager'),
        'staf' => $make($stafPos),
        'other' => $make($otherPos),
        'hr' => $make(null, 'hr_admin'),
    ];
}
