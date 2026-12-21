<?php

declare(strict_types=1);

namespace App\Domain\Approval\Actions;

use App\Domain\Approval\Enums\ApprovalActionType as Act;
use App\Domain\Approval\Enums\ApprovalStatus as Status;
use App\Domain\Approval\Models\ApprovalAction;
use App\Domain\Approval\Models\ApprovalRequest;
use App\Domain\Approval\Notifications\ApprovalNotification;
use App\Domain\Attendance\Services\WorkdayCalendar;
use App\Domain\Organization\Services\SupervisorResolver;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Eskalasi approval (docs/04 §7, FR-APV-06). Dijalankan tiap jam; idempotent per step.
 *
 * Definisi "jam berlalu": selisih jam kalender sejak step aktif, DIKURANGI jam yang jatuh pada hari non-kerja
 * (Sabtu/Minggu/libur nasional via WorkdayCalendar, jadwal default Senin–Jumat). Jadi jam malam tetap terhitung.
 *   ≥ 1× SLA → reminder ke approver (sekali per step).
 *   ≥ 2× SLA → pindah ke atasan langsung approver (sekali per step), ApprovalAction ESCALATED (actor null = sistem).
 * Step ROLE (tidak ada satu approver): hanya reminder ke pemegang role, tidak dieskalasi (tak ada "atasan"); dicatat di log.
 */
class EscalateApprovals
{
    public function __construct(private readonly SupervisorResolver $resolver, private readonly WorkdayCalendar $calendar) {}

    /** @return array{reminded: int, escalated: int} */
    public function handle(): array
    {
        $count = ['reminded' => 0, 'escalated' => 0];

        ApprovalRequest::query()->whereIn('status', [Status::PENDING, Status::CANCEL_PENDING])
            ->whereNotNull('current_step_sequence')
            ->whereHas('flow', fn ($q) => $q->where('escalation_enabled', true))
            ->orderBy('id')->pluck('id')
            ->each(function (int $id) use (&$count) {
                $result = DB::transaction(fn () => $this->process($id));
                if ($result) {
                    $count[$result]++;
                }
            });

        return $count;
    }

    private function process(int $id): ?string
    {
        $request = ApprovalRequest::query()->whereKey($id)->lockForUpdate()->with('flow.steps')->first();
        if (! $request || ! in_array($request->status, [Status::PENDING, Status::CANCEL_PENDING], true) || $request->current_step_sequence === null) {
            return null;
        }

        $step = $request->flow->steps->firstWhere('sequence', $request->current_step_sequence);
        $sla = (int) ($step?->sla_hours ?? config('hcms.approval.default_sla_hours'));
        $start = $this->stepStart($request);
        $elapsed = $this->workingHours($start, CarbonImmutable::now());

        if ($sla <= 0 || $elapsed < $sla) {
            return null;
        }

        if ($elapsed >= 2 * $sla && $this->escalate($request, $start)) {
            return 'escalated';
        }

        return $this->remind($request, $start) ? 'reminded' : null;
    }

    private function remind(ApprovalRequest $request, CarbonImmutable $start): bool
    {
        $users = $request->current_approver_id
            ? User::query()->whereKey($request->current_approver_id)->get()
            : User::role($request->current_role)->where('is_active', true)->get();
        $requesterUserId = $request->requester()->value('user_id');
        $sent = false;

        foreach ($users->reject(fn (User $u) => $u->id === $requesterUserId) as $user) {
            if ($this->hasNotification($user, $request, 'reminder', $start)) {
                continue;
            }
            $user->notify(new ApprovalNotification($request, 'reminder'));
            $sent = true;
        }

        return $sent;
    }

    private function escalate(ApprovalRequest $request, CarbonImmutable $start): bool
    {
        $already = ApprovalAction::query()->where('approval_request_id', $request->id)->where('action', Act::ESCALATED)
            ->where('step_sequence', $request->current_step_sequence)->where('created_at', '>=', $start)->exists();
        if ($already) {
            return false;
        }

        $current = $request->current_approver_id ? User::query()->with('employee')->find($request->current_approver_id) : null;
        $boss = $current?->employee ? $this->resolver->atasanLangsung($current->employee) : null;
        $bossUser = $boss?->user;
        $requesterUserId = $request->requester()->value('user_id');

        if (! $bossUser || ! $bossUser->is_active || $bossUser->id === $requesterUserId || $bossUser->id === $current->id) {
            // Tidak ada tujuan eskalasi yang sah: biarkan di approver saat ini (reminder tetap berjalan).
            Log::info('approval.escalation.skipped', ['approval_request' => $request->public_id, 'step' => $request->current_step_sequence]);

            return false;
        }

        ApprovalAction::query()->create([
            'approval_request_id' => $request->id, 'step_sequence' => $request->current_step_sequence,
            'actor_id' => null, 'on_behalf_of_id' => $current->id, 'action' => Act::ESCALATED,
            'note' => __('Dieskalasi otomatis karena melewati SLA.'),
        ]);
        $request->update(['current_approver_id' => $bossUser->id]);
        activity('approval')->performedOn($request)->event('escalated')
            ->withProperties(['step' => $request->current_step_sequence, 'from' => $current->id, 'to' => $bossUser->id])->log('ESCALATED');
        $bossUser->notify(new ApprovalNotification($request, 'escalated'));

        return true;
    }

    /** Waktu step aktif = aksi terakhir selain ESCALATED (SUBMIT/RESUBMIT/CANCEL/APPROVE step sebelumnya). */
    private function stepStart(ApprovalRequest $request): CarbonImmutable
    {
        $at = ApprovalAction::query()->where('approval_request_id', $request->id)->where('action', '!=', Act::ESCALATED)
            ->orderByDesc('id')->value('created_at');

        return CarbonImmutable::parse($at ?? $request->submitted_at);
    }

    private function hasNotification(User $user, ApprovalRequest $request, string $kind, CarbonImmutable $since): bool
    {
        return $user->notifications()->where('created_at', '>=', $since)
            ->whereRaw("(data::jsonb)->>'approval_request_id' = ? and (data::jsonb)->>'kind' = ? and (data::jsonb)->>'step' = ?",
                [$request->public_id, $kind, (string) $request->current_step_sequence])->exists();
    }

    /** Jam kalender antara $from..$to yang jatuh pada hari kerja (zona tampilan). */
    private function workingHours(CarbonImmutable $from, CarbonImmutable $to): float
    {
        $tz = config('hcms.display_timezone');
        $from = $from->setTimezone($tz);
        $to = $to->setTimezone($tz);
        $seconds = 0;

        for ($day = $from->startOfDay(); $day <= $to; $day = $day->addDay()) {
            if (! $this->calendar->isWorkday(null, $day)) {
                continue;
            }
            $seconds += max(0, min($to->timestamp, $day->addDay()->timestamp) - max($from->timestamp, $day->timestamp));
        }

        return $seconds / 3600;
    }
}
