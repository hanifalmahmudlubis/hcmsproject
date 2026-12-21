<?php

use App\Domain\Approval\Enums\ApprovalActionType as Act;
use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Employee\Models\EmployeeAssignment;
use Tests\Fixtures\DummyApprovable;

require_once __DIR__.'/../Approval/ApprovalWorld.php';

/** docs/03 §3 "Mutasi saat pengajuan PENDING" + FR-ORG-06: pengajuan berjalan tetap ke approver lama; pengajuan baru ke atasan baru. */
it('FR-ORG-06: a pending request stays with the old approver after the structure changes, new requests follow it', function () {
    $w = approvalWorld();
    $svc = app(ApprovalService::class);

    $req = ($w->submit)(1);
    expect($req->current_approver_id)->toBe($w->kasi->id);

    // Kasi dimutasi keluar jabatan per kemarin → jabatannya kosong, atasan baru staf = Manager (BOD-2).
    EmployeeAssignment::query()->where('employee_id', $w->kasi->employee->id)->update(['effective_to' => today()->subDay()]);

    expect($req->fresh()->current_approver_id)->toBe($w->kasi->id);
    $req = $svc->act($req->fresh(), $w->kasi, Act::APPROVE); // approver lama tetap sah bertindak
    expect($req->current_role)->toBe('hr_admin');

    $second = ($w->submit)(1);
    expect($second->current_approver_id)->toBe($w->mgr->id);
});

/** docs/03 §3: jabatan atasan kosong naik ke level berikutnya, juga untuk approver BOD-n. */
it('docs/03: SUPERIOR_AT_LEVEL climbs to the next holder when the target level is vacant, and top requester is skipped', function () {
    $w = approvalWorld();
    $svc = app(ApprovalService::class);

    // Manager (BOD-2) mengajukan: atasan langsung = tidak ada (puncak) → step 1 dilewati, langsung HR.
    $mgrEmp = $w->mgr->employee;
    $req = $svc->start(DummyApprovable::query()->create(['employee_id' => $mgrEmp->id, 'days' => 1]), $w->mgr);

    expect($req->current_approver_id)->toBeNull()->and($req->current_role)->toBe('hr_admin');
});
