<?php

declare(strict_types=1);

namespace App\Domain\Employee\Models;

use App\Domain\Attendance\Models\WorkLocation;
use App\Domain\Attendance\Models\WorkSchedule;
use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Enums\EmploymentType;
use App\Domain\Employee\Enums\Gender;
use App\Domain\Employee\Enums\PtkpStatus;
use App\Models\Concerns\HasPublicId;
use App\Models\User;
use Database\Factories\Employee\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UseFactory(EmployeeFactory::class)]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory, HasPublicId, SoftDeletes;

    protected $fillable = [
        'user_id', 'employee_number', 'full_name', 'birth_place', 'birth_date', 'gender', 'religion',
        'marital_status', 'ptkp_status', 'bank_name', 'bpjs_kes_no', 'bpjs_tk_no', 'phone', 'address',
        'employment_type', 'join_date', 'permanent_date', 'end_date', 'status',
        'work_location_id', 'work_schedule_id', 'supervisor_override_id',
        // Data sensitif — terenkripsi di level aplikasi (docs/09 §7)
        'nik_ktp_enc', 'nik_ktp_hash', 'npwp_enc', 'bank_account_enc',
    ];

    protected $hidden = ['id', 'nik_ktp_enc', 'nik_ktp_hash', 'npwp_enc', 'bank_account_enc'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'immutable_date',
            'join_date' => 'immutable_date',
            'permanent_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'gender' => Gender::class,
            'ptkp_status' => PtkpStatus::class,
            'employment_type' => EmploymentType::class,
            'status' => EmployeeStatus::class,
            'nik_ktp_enc' => 'encrypted',
            'npwp_enc' => 'encrypted',
            'bank_account_enc' => 'encrypted',
        ];
    }

    /** HMAC NIK untuk pencarian exact tanpa menyimpan plaintext. */
    public static function hashNik(string $nik): string
    {
        return hash_hmac('sha256', $nik, (string) config('app.key'));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<EmployeeAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(EmployeeAssignment::class);
    }

    /** @return HasMany<FamilyMember, $this> */
    public function familyMembers(): HasMany
    {
        return $this->hasMany(FamilyMember::class);
    }

    /** @return HasMany<EmployeeSalary, $this> */
    public function salaries(): HasMany
    {
        return $this->hasMany(EmployeeSalary::class);
    }

    /** @return BelongsTo<WorkLocation, $this> */
    public function workLocation(): BelongsTo
    {
        return $this->belongsTo(WorkLocation::class);
    }

    /** @return BelongsTo<WorkSchedule, $this> */
    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class);
    }

    /** @return BelongsTo<Employee, $this> */
    public function supervisorOverride(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supervisor_override_id');
    }

    /**
     * Scope data baris (docs/09 §3): HR melihat semua; selain itu diri sendiri + seluruh
     * pemegang jabatan di bawah jabatan yang dipegang user (rekursif, termasuk Plt/Pjs).
     * Dipakai di semua query list dan di EmployeePolicy::view.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->hasRole('hr_admin') || $user->hasRole('integration')) {
            return; // integration: baca org-wide, dibatasi ability token. shortcut: hr_scope_unit_id (HR per site) belum ada, tambah saat dibutuhkan multi-site.
        }

        $today = now(config('hcms.display_timezone'))->toDateString();
        $active = fn (string $alias) => "{$alias}.effective_from <= ? AND ({$alias}.effective_to IS NULL OR {$alias}.effective_to >= ?)";

        $query->where(fn (Builder $q) => $q
            ->where('employees.user_id', $user->id)
            ->orWhereIn('employees.id', fn ($sub) => $sub->fromRaw(
                "(WITH RECURSIVE subtree AS (
                    SELECT p.id FROM positions p
                    WHERE p.parent_position_id IN (
                        SELECT ea.position_id FROM employee_assignments ea
                        JOIN employees me ON me.id = ea.employee_id
                        WHERE me.user_id = ? AND {$active('ea')})
                    UNION
                    SELECT c.id FROM positions c JOIN subtree s ON c.parent_position_id = s.id
                ) SELECT ea2.employee_id FROM employee_assignments ea2
                  WHERE ea2.position_id IN (SELECT id FROM subtree) AND {$active('ea2')}) AS visible",
                [$user->id, $today, $today, $today, $today]
            )->select('visible.employee_id')));
    }
}
