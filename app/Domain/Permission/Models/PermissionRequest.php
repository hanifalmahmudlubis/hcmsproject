<?php

declare(strict_types=1);

namespace App\Domain\Permission\Models;

use App\Domain\Employee\Models\Employee;
use App\Domain\Permission\Enums\PermissionRequestStatus;
use App\Domain\Permission\Enums\PermissionType;
use App\Models\Concerns\HasPublicId;
use Database\Factories\Permission\PermissionRequestFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(PermissionRequestFactory::class)]
class PermissionRequest extends Model
{
    /** @use HasFactory<PermissionRequestFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['employee_id', 'type', 'date', 'start_time', 'end_time', 'destination', 'reason', 'attachment_path', 'status'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'type' => PermissionType::class,
            'date' => 'immutable_date',
            'status' => PermissionRequestStatus::class,
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
