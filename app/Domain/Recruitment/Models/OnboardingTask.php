<?php

declare(strict_types=1);

namespace App\Domain\Recruitment\Models;

use App\Domain\Employee\Models\Employee;
use App\Models\User;
use Database\Factories\Recruitment\OnboardingTaskFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(OnboardingTaskFactory::class)]
class OnboardingTask extends Model
{
    /** @use HasFactory<OnboardingTaskFactory> */
    use HasFactory;

    protected $fillable = ['employee_id', 'title', 'assignee_id', 'due_date', 'done_at'];

    protected function casts(): array
    {
        return [
            'due_date' => 'immutable_date',
            'done_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }
}
