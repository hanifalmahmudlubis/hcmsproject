<?php

namespace Tests\Fixtures;

use App\Domain\Approval\Contracts\Approvable;
use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Domain\Employee\Models\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Modul contoh untuk menguji engine approval tanpa modul nyata (docs/17 Tahap 3). */
class DummyApprovable extends Model implements Approvable
{
    protected $table = 'dummy_approvables';

    protected $guarded = [];

    protected $casts = ['hooks' => 'array'];

    public static function createTable(): void
    {
        Schema::create('dummy_approvables', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id');
            $t->unsignedInteger('days')->default(1);
            $t->jsonb('hooks')->nullable();
            $t->timestamps();
        });
    }

    public function approvalRequestType(): ApprovalRequestType
    {
        return ApprovalRequestType::LEAVE;
    }

    public function requester(): Employee
    {
        return Employee::query()->findOrFail($this->employee_id);
    }

    public function approvalContext(): array
    {
        return ['days' => $this->days];
    }

    public function onApproved(): void
    {
        $this->hook('approved');
    }

    public function onRejected(): void
    {
        $this->hook('rejected');
    }

    public function onCancelled(): void
    {
        $this->hook('cancelled');
    }

    private function hook(string $name): void
    {
        $this->update(['hooks' => [...($this->hooks ?? []), $name]]);
    }
}
