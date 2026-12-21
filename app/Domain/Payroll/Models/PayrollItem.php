<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Models;

use App\Domain\Employee\Models\Employee;
use App\Domain\Payroll\Enums\PayrollRunStatus;
use App\Models\Concerns\HasPublicId;
use App\Models\User;
use Database\Factories\Payroll\PayrollItemFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(PayrollItemFactory::class)]
class PayrollItem extends Model
{
    /** @use HasFactory<PayrollItemFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['run_id', 'employee_id', 'gross', 'total_deduction', 'take_home_pay', 'pph21', 'calculation_snapshot', 'payslip_path'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'gross' => 'integer',
            'total_deduction' => 'integer',
            'take_home_pay' => 'integer',
            'pph21' => 'integer',
            'calculation_snapshot' => 'array',
        ];
    }

    /** @return BelongsTo<PayrollRun, $this> */
    public function run(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'run_id');
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return HasMany<PayrollItemLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(PayrollItemLine::class);
    }

    /**
     * Slip milik user pada run PUBLISHED, terbaru dulu (FR-PAY-06, TC-SEC-01).
     *
     * @param  Builder<self>  $query
     */
    public function scopeOwnPublished(Builder $query, User $user): void
    {
        $query->whereHas('employee', fn ($q) => $q->where('user_id', $user->id))
            ->join('payroll_runs as pr', 'pr.id', '=', 'payroll_items.run_id')
            ->where('pr.status', PayrollRunStatus::PUBLISHED->value)
            ->join('payroll_periods as pp', 'pp.id', '=', 'pr.period_id')
            ->select('payroll_items.*')
            ->orderByDesc('pp.year')->orderByDesc('pp.month')->orderByDesc('pr.id');
    }
}
