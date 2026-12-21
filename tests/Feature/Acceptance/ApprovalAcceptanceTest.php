<?php

use App\Domain\Approval\Enums\ApprovalActionType as Act;
use App\Domain\Approval\Models\ApprovalFlow;
use App\Domain\Approval\Models\ApprovalFlowStep;
use App\Domain\Approval\Services\ApprovalService;
use Database\Seeders\ApprovalFlowSeeder;

require_once __DIR__.'/../Approval/ApprovalWorld.php';

/** docs/04 §4 & §8: flow default per jenis pengajuan. Format: urutan "tipe:nilai". */
it('seeds the default flows exactly as docs/04 §4 and §8', function () {
    $this->seed(ApprovalFlowSeeder::class);

    $shape = fn (string $type) => ApprovalFlow::query()->where('request_type', $type)->sole()
        ->steps()->orderBy('sequence')->get()->map(fn ($s) => $s->approver_type->value.($s->approver_value !== null ? ':'.$s->approver_value : ''))->all();

    expect($shape('LEAVE'))->toBe(['DIRECT_SUPERIOR', 'SUPERIOR_AT_LEVEL:2', 'ROLE:hr_admin'])
        ->and($shape('PERMISSION'))->toBe(['DIRECT_SUPERIOR'])
        ->and($shape('OVERTIME'))->toBe(['DIRECT_SUPERIOR', 'SUPERIOR_AT_LEVEL:2'])
        ->and($shape('ATTENDANCE_CORRECTION'))->toBe(['DIRECT_SUPERIOR', 'ROLE:hr_admin'])
        ->and($shape('BUSINESS_TRIP'))->toBe(['DIRECT_SUPERIOR', 'SUPERIOR_AT_LEVEL:2', 'SUPERIOR_AT_LEVEL:1', 'SUPERIOR_AT_LEVEL:0', 'ROLE:finance'])
        ->and($shape('TRAINING'))->toBe(['DIRECT_SUPERIOR', 'ROLE:hr_training'])
        ->and($shape('MPP'))->toBe(['SUPERIOR_AT_LEVEL:1', 'ROLE:hr_admin', 'ROLE:bod']);

    // docs/04 §4: step 2 LEAVE hanya aktif bila days > 5.
    expect(ApprovalFlowStep::query()->where('name', 'BOD-2')->whereHas('flow', fn ($q) => $q->where('request_type', 'LEAVE'))->sole()->condition)
        ->toEqual(['field' => 'days', 'op' => '>', 'value' => 5]);
});

/** docs/04 §2: operator kondisi > >= < <= == in. Step 2 (BOD-2) aktif hanya bila kondisi terpenuhi untuk days. */
it('evaluates every condition operator (FR-APV-03)', function (array $condition, int $days, bool $bod2Active) {
    $w = approvalWorld();
    $w->flow->steps()->where('sequence', 2)->update(['condition' => json_encode($condition)]);

    $req = ($w->submit)($days);
    $req = app(ApprovalService::class)->act($req, $w->kasi, Act::APPROVE);

    expect($req->current_step_sequence)->toBe($bod2Active ? 2 : 3);
})->with([
    '> true' => [['field' => 'days', 'op' => '>', 'value' => 5], 6, true],
    '> boundary' => [['field' => 'days', 'op' => '>', 'value' => 5], 5, false],
    '>= boundary' => [['field' => 'days', 'op' => '>=', 'value' => 5], 5, true],
    '>= false' => [['field' => 'days', 'op' => '>=', 'value' => 5], 4, false],
    '< true' => [['field' => 'days', 'op' => '<', 'value' => 3], 2, true],
    '< boundary' => [['field' => 'days', 'op' => '<', 'value' => 3], 3, false],
    '<= boundary' => [['field' => 'days', 'op' => '<=', 'value' => 3], 3, true],
    '== true' => [['field' => 'days', 'op' => '==', 'value' => 4], 4, true],
    '== false' => [['field' => 'days', 'op' => '==', 'value' => 4], 5, false],
    'in true' => [['field' => 'days', 'op' => 'in', 'value' => [2, 4, 6]], 4, true],
    'in false' => [['field' => 'days', 'op' => 'in', 'value' => [2, 4, 6]], 5, false],
    'any (OR)' => [['any' => [['field' => 'days', 'op' => '<', 'value' => 2], ['field' => 'days', 'op' => '>', 'value' => 8]]], 9, true],
    'all (AND) false' => [['all' => [['field' => 'days', 'op' => '>', 'value' => 2], ['field' => 'days', 'op' => '<', 'value' => 4]]], 5, false],
]);

/** docs/04 §6.5: approval_actions append-only, termasuk pencatatan seluruh jalur approve → reject. */
it('records the whole decision trail in order and never lets history be altered (FR-APV-08)', function () {
    $w = approvalWorld();
    $svc = app(ApprovalService::class);

    $req = $svc->act(($w->submit)(1), $w->kasi, Act::APPROVE);
    $svc->act($req, $w->hr, Act::REJECT, 'Dokumen kurang');

    $actions = $req->actions()->orderBy('id')->get();
    expect($actions->pluck('action')->map->value->all())->toBe(['SUBMIT', 'APPROVE', 'REJECT'])
        ->and($actions->last()->note)->toBe('Dokumen kurang');
    expect(fn () => $actions->first()->update(['note' => 'diubah']))->toThrow(Exception::class);
    expect(fn () => $actions->first()->delete())->toThrow(Exception::class);
});

/** docs/04 §6.3: approver yang sama di 2 step berurutan. Belum ada opsi auto-approve → perilaku saat ini: aksi diminta di tiap step. */
it('docs/04 §6.3: the same person on two consecutive steps must act on both (auto-approve option not built)', function () {
    $w = approvalWorld();
    $w->flow->steps()->where('sequence', 2)->update(['approver_type' => 'USER', 'approver_value' => (string) $w->kasi->id, 'condition' => null]);
    $svc = app(ApprovalService::class);

    $req = $svc->act(($w->submit)(1), $w->kasi, Act::APPROVE);
    expect($req->current_step_sequence)->toBe(2)->and($req->current_approver_id)->toBe($w->kasi->id);

    $req = $svc->act($req, $w->kasi, Act::APPROVE);
    expect($req->current_step_sequence)->toBe(3);
});
