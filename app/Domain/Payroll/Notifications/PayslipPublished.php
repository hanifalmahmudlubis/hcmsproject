<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Notifications;

use App\Domain\Payroll\Models\PayrollItem;
use Illuminate\Notifications\Notification;

/** In-app (database): slip gaji periode tersedia. Tanpa nominal (notifikasi bisa terlihat di layar bersama). */
class PayslipPublished extends Notification
{
    public function __construct(private readonly PayrollItem $item) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $period = $this->item->run->period;

        return [
            'kind' => 'payslip',
            'payslip_id' => $this->item->public_id,
            'message' => __('Slip gaji periode :m/:y sudah tersedia.', ['m' => sprintf('%02d', $period->month), 'y' => $period->year]),
        ];
    }
}
