<?php

declare(strict_types=1);

namespace App\Domain\Approval\Contracts;

use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Domain\Employee\Models\Employee;

/**
 * Kontrak pengajuan yang bisa di-approve (docs/04 §5). Efek samping (potong saldo, tandai absensi)
 * HANYA di hook on*; hook dipanggil di dalam transaksi ApprovalService.
 */
interface Approvable
{
    public function approvalRequestType(): ApprovalRequestType;

    public function requester(): Employee;

    /** Data untuk kondisi step, mis. ['days' => 6, 'total_amount' => 12000000]. @return array<string, mixed> */
    public function approvalContext(): array;

    public function onApproved(): void;

    public function onRejected(): void;

    public function onCancelled(): void;
}
