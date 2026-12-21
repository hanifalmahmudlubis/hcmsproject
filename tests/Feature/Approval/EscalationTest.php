<?php

use App\Domain\Approval\Enums\ApprovalActionType;
use App\Domain\Approval\Models\ApprovalAction;
use App\Domain\Approval\Services\ApprovalService;
use Carbon\Carbon;

require_once __DIR__.'/ApprovalWorld.php';

beforeEach(fn () => Carbon::setTestNow('2026-03-02 09:00:00', config('hcms.display_timezone'))); // Senin
afterEach(fn () => Carbon::setTestNow());

function notes($user, string $kind): int
{
    return $user->notifications()->whereRaw("(data::jsonb)->>'kind' = ?", [$kind])->count();
}

it('does nothing before SLA, reminds once after SLA, escalates once after 2x SLA', function () {
    $w = approvalWorld();
    $req = ($w->submit)(1); // step 1 → kasi
    expect($req->current_approver_id)->toBe($w->kasi->id);

    $this->artisan('approvals:escalate')->assertSuccessful();
    expect(notes($w->kasi, 'reminder'))->toBe(0);

    Carbon::setTestNow(now()->addHours(17)); // > 16 jam SLA default
    $this->artisan('approvals:escalate');
    $this->artisan('approvals:escalate');
    expect(notes($w->kasi, 'reminder'))->toBe(1)->and($req->refresh()->current_approver_id)->toBe($w->kasi->id);

    Carbon::setTestNow(now()->addHours(16)); // total 33 jam ≥ 2×SLA
    $this->artisan('approvals:escalate');
    $this->artisan('approvals:escalate');
    $req->refresh();
    expect($req->current_approver_id)->toBe($w->mgr->id)
        ->and(notes($w->mgr, 'escalated'))->toBe(1)
        ->and(ApprovalAction::query()->where('action', 'ESCALATED')->count())->toBe(1)
        ->and(ApprovalAction::query()->where('action', 'ESCALATED')->first()->on_behalf_of_id)->toBe($w->kasi->id);
});

it('skips non-working hours (weekend)', function () {
    $w = approvalWorld();
    Carbon::setTestNow('2026-03-06 17:00:00', config('hcms.display_timezone')); // Jumat sore
    $req = ($w->submit)(1);

    Carbon::setTestNow('2026-03-08 20:00:00', config('hcms.display_timezone')); // Minggu malam: baru 7 jam kerja
    $this->artisan('approvals:escalate');
    expect(notes($w->kasi, 'reminder'))->toBe(0);

    Carbon::setTestNow('2026-03-09 15:00:00', config('hcms.display_timezone')); // Senin 15:00 → 7 + 15 = 22 jam
    $this->artisan('approvals:escalate');
    expect(notes($w->kasi, 'reminder'))->toBe(1)->and($req->refresh()->current_approver_id)->toBe($w->kasi->id);
});

it('leaves request in place when approver has no superior, and respects escalation_enabled', function () {
    $w = approvalWorld();
    $req = ($w->submit)(1);
    $w->flow->update(['escalation_enabled' => false]);
    Carbon::setTestNow(now()->addHours(40));
    $this->artisan('approvals:escalate');
    expect(notes($w->kasi, 'reminder'))->toBe(0);

    $w->flow->update(['escalation_enabled' => true]);
    $req->update(['current_approver_id' => $w->mgr->id]); // mgr = puncak hierarki
    $this->artisan('approvals:escalate');
    expect($req->refresh()->current_approver_id)->toBe($w->mgr->id)
        ->and(ApprovalAction::query()->where('action', 'ESCALATED')->count())->toBe(0)
        ->and(notes($w->mgr, 'reminder'))->toBe(1);
});

it('reminds role holders on ROLE step without escalating', function () {
    $w = approvalWorld();
    $req = ($w->submit)(1);
    app(ApprovalService::class)->act($req, $w->kasi, ApprovalActionType::APPROVE);
    expect($req->refresh()->current_role)->toBe('hr_admin');

    Carbon::setTestNow(now()->addHours(40));
    $this->artisan('approvals:escalate');
    expect(notes($w->hr, 'reminder'))->toBe(1)->and(ApprovalAction::query()->where('action', 'ESCALATED')->count())->toBe(0);
});
