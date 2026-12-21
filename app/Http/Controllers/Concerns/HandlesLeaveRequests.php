<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Domain\Employee\Models\Employee;
use App\Domain\Leave\Actions\SubmitLeaveRequest;
use App\Domain\Leave\Models\LeaveBalance;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Leave\Models\LeaveType;
use App\Domain\Leave\Services\LeaveBalanceService;
use App\Http\Requests\Leave\LeaveRequestRequest;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Dipakai controller API & Web cuti. */
trait HandlesLeaveRequests
{
    use ResolvesAttendanceEmployee;

    /** @return array<int|string, mixed> */
    protected function leaveRelations(bool $detail = false): array
    {
        return [
            'employee:id,public_id,full_name', 'leaveType' => fn ($q) => $q->withTrashed(), 'approvalRequest.currentApprover:id,name',
            ...($detail ? ['approvalRequest.actions.actor:id,name', 'approvalRequest.actions.onBehalfOf:id,name'] : []),
        ];
    }

    /**
     * Saldo per jenis yang memotong saldo; baris dibuat malas (dikunci) di dalam transaksi.
     *
     * @return Collection<int, LeaveBalance>
     */
    protected function ownBalances(Employee $employee, int $year): Collection
    {
        $today = CarbonImmutable::today(config('hcms.display_timezone'));
        $on = $year === $today->year ? $today : null; // tahun berjalan: hak dihitung per hari ini, bukan akhir tahun
        $service = app(LeaveBalanceService::class);

        return DB::transaction(fn () => LeaveType::query()->where('deducts_balance', true)->orderBy('name')->get()
            ->map(fn (LeaveType $type) => $service->lock($employee, $type, $year, $on)->setRelation('leaveType', $type)));
    }

    protected function submitLeave(LeaveRequestRequest $request, SubmitLeaveRequest $submit): LeaveRequest
    {
        $employee = $this->ownEmployee($request->user());
        $disk = config('hcms.attendance.photo_disk');
        $path = $request->file('attachment')?->store('leave-attachments', $disk) ?: null;

        try {
            return $submit->handle($employee, $request->user(), [
                ...$request->safe()->only(['start_date', 'end_date', 'reason']),
                'leave_type_id' => (int) LeaveType::query()->where('public_id', $request->validated('leave_type_id'))->value('id'),
                'attachment_path' => $path,
            ]);
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk($disk)->delete($path); // jangan tinggalkan file yatim saat pengajuan gagal
            }
            throw $e;
        }
    }
}
