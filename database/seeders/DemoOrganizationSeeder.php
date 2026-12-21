<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Attendance\Models\WorkLocation;
use App\Domain\Attendance\Models\WorkSchedule;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Employee\Models\EmployeeSalary;
use App\Domain\Organization\Models\Grade;
use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Organization\Models\Position;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Struktur demo BOD → BOD-4 + TEPAT 20 karyawan sintetis, semuanya punya akun login (docs/03 §4). HANYA local/staging.
 * Satu jabatan Asman (Produksi) sengaja kosong untuk memperlihatkan resolver naik level.
 * Akun: user demo (bod@, manager@, employee@, hr.admin@, payroll.officer@, payroll.approver@ — lihat DemoUserSeeder) dihubungkan;
 * karyawan lain mendapat karyawanNN@demo.test / password123 (BOD → bod, BOD-1..4 → manager, staf → employee; selalu plus employee).
 * Harus jalan setelah DemoUserSeeder: user demo dihubungkan ke karyawan.
 */
class DemoOrganizationSeeder extends Seeder
{
    private const FROM = '2020-01-01';

    /** Angka sintetis (rupiah) per level BOD; 5 = staf. [kode grade, gaji pokok, basis tunjangan kinerja]. */
    private const PAY = [
        0 => ['G-BOD', 45_000_000, 25_000_000], 1 => ['G-1', 25_000_000, 12_000_000], 2 => ['G-2', 17_000_000, 8_000_000],
        3 => ['G-3', 12_000_000, 5_500_000], 4 => ['G-4', 9_000_000, 4_000_000], 5 => ['G-5', 6_000_000, 2_500_000],
    ];

    /** @var array<int, Grade> */
    private array $grades = [];

    private int $seq = 0;

    private WorkLocation $location;

    private WorkSchedule $schedule;

    public function run(): void
    {
        if (app()->isProduction() || OrgUnit::query()->where('code', 'DIR-UTAMA')->exists()) {
            return;
        }

        DB::transaction(function () {
            $this->location = WorkLocation::query()->create(['name' => 'Kantor Pusat (demo)', 'latitude' => -6.9175, 'longitude' => 107.6191, 'radius_m' => 200]);
            foreach (self::PAY as $level => [$code, , $tukin]) {
                $this->grades[$level] = Grade::query()->create(['code' => $code, 'name' => "Grade $code", 'tukin_base_amount' => $tukin]);
            }
            $this->schedule = WorkSchedule::query()->create(['name' => 'Reguler 5 hari', 'work_days' => [1, 2, 3, 4, 5], 'start_time' => '07:30', 'end_time' => '16:30', 'late_tolerance_min' => 10]);

            [$dirutUnit, $dirut] = $this->structural(null, null, 'DIR-UTAMA', 'Direktorat Utama', 'Direktorat', 'Direktur Utama', 0);
            $this->fill($dirut);

            foreach (['PROD' => 'Produksi', 'KSDM' => 'Keuangan & SDM'] as $dirCode => $dirName) {
                [$dirUnit, $dir] = $this->structural($dirutUnit, $dirut, "DIR-$dirCode", "Direktorat $dirName", 'Direktorat', "Direktur $dirName", 0);
                $this->fill($dir, $dirCode === 'PROD' ? 'bod' : null);

                [$divUnit, $gm] = $this->structural($dirUnit, $dir, "DIV-$dirCode", "Divisi $dirName", 'Divisi', "GM $dirName", 1);
                $this->fill($gm);
                [$depUnit, $mgr] = $this->structural($divUnit, $gm, "DEP-$dirCode", "Departemen $dirName", 'Departemen', "Manager $dirName", 2);
                $this->fill($mgr, $dirCode === 'PROD' ? 'manager' : null);
                [$bagUnit, $asman] = $this->structural($depUnit, $mgr, "BAG-$dirCode", "Bagian $dirName", 'Bagian', "Asisten Manager $dirName", 3);
                if ($dirCode !== 'PROD') {
                    $this->fill($asman); // Asman Produksi sengaja kosong (demo resolver naik level)
                }
                [$seksiUnit, $kasi] = $this->structural($bagUnit, $asman, "SKS-$dirCode", "Seksi $dirName", 'Seksi', "Kepala Seksi $dirName", 4);
                $this->fill($kasi);

                $staf = [];
                foreach ([1, 2] as $s) {
                    $staf[$s] = Position::query()->create(['org_unit_id' => $seksiUnit->id, 'parent_position_id' => $kasi->id,
                        'grade_id' => $this->grades[5]->id, 'code' => "STF-$dirCode$s", 'name' => "Staf $dirName $s", 'is_structural' => false, 'overtime_eligible' => true]);
                }
                // 5 staf per direktorat: user demo berperan lebih dulu, sisanya generik.
                $roles = $dirCode === 'PROD' ? ['employee', null, null, null, null] : ['hr_admin', 'payroll_officer', 'payroll_approver', null, null];
                foreach ($roles as $i => $role) {
                    $this->fill($staf[$i < 3 ? 1 : 2], $role);
                }
            }
        });
    }

    /** @return array{0: OrgUnit, 1: Position} */
    private function structural(?OrgUnit $parentUnit, ?Position $parentPos, string $code, string $unitName, string $levelName, string $posName, int $level): array
    {
        $unit = OrgUnit::query()->create(['parent_id' => $parentUnit?->id, 'code' => $code, 'name' => $unitName, 'level_name' => $levelName, 'effective_from' => self::FROM]);
        $pos = Position::query()->create(['org_unit_id' => $unit->id, 'parent_position_id' => $parentPos?->id, 'code' => "P-$code", 'grade_id' => $this->grades[$level]->id,
            'name' => $posName, 'bod_level' => $level, 'is_structural' => true, 'overtime_eligible' => $level >= 4]);
        $unit->update(['head_position_id' => $pos->id]);

        return [$unit, $pos];
    }

    /** Buat karyawan sintetis pada jabatan; bila $demoRole diisi, hubungkan ke user demo role itu. */
    private function fill(Position $position, ?string $demoRole = null): Employee
    {
        $user = $demoRole ? User::query()->where('email', str_replace('_', '.', $demoRole).'@demo.test')->first() : null;
        $this->seq++;
        $user ??= $this->createUser($position);

        $employee = Employee::factory()->create([
            'employee_number' => sprintf('DEMO%04d', $this->seq),
            'full_name' => $user->name,
            'user_id' => $user->id,
            'join_date' => self::FROM,
            'work_location_id' => $this->location->id,
            'work_schedule_id' => $this->schedule->id,
        ]);
        EmployeeAssignment::query()->create(['employee_id' => $employee->id, 'position_id' => $position->id,
            'type' => 'DEFINITIF', 'is_primary' => true, 'effective_from' => self::FROM]);
        EmployeeSalary::query()->create(['employee_id' => $employee->id, 'effective_from' => self::FROM, 'reason' => 'Data demo',
            'basic_salary' => self::PAY[$position->bod_level?->value ?? 5][1]]);

        return $employee;
    }

    private function createUser(Position $position): User
    {
        $user = User::query()->create(['name' => fake('id_ID')->name(), 'email' => sprintf('karyawan%02d@demo.test', $this->seq), 'password' => 'password123']);
        $role = match (true) {
            $position->bod_level === null => null,
            $position->bod_level->value === 0 => 'bod',
            default => 'manager',
        };
        $user->syncRoles(array_values(array_filter(['employee', $role])));

        return $user;
    }
}
