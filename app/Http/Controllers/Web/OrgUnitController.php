<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Organization\Actions\SaveOrgUnit;
use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Organization\Services\OrgStructure;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\OrgUnitRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrgUnitController extends Controller
{
    public function index(OrgStructure $structure): View
    {
        return view('organization.units.index', ['tree' => $structure->unitTree(), 'units' => $structure->units()]);
    }

    public function store(OrgUnitRequest $request, SaveOrgUnit $save): RedirectResponse
    {
        $unit = $save->handle(new OrgUnit, $request->validated(), $request->user());

        return to_route('org-units.index')->with('status', __('Unit :name dibuat.', ['name' => $unit->name]));
    }

    public function edit(OrgUnit $orgUnit, OrgStructure $structure): View
    {
        return view('organization.units.edit', ['unit' => $orgUnit->load('parent'), 'units' => $structure->units()]);
    }

    public function update(OrgUnitRequest $request, OrgUnit $orgUnit, SaveOrgUnit $save): RedirectResponse
    {
        $save->handle($orgUnit, $request->validated(), $request->user());

        return to_route('org-units.index')->with('status', __('Unit :name diperbarui.', ['name' => $orgUnit->name]));
    }
}
