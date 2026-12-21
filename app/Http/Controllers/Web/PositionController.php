<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Organization\Actions\SavePosition;
use App\Domain\Organization\Models\Position;
use App\Domain\Organization\Services\OrgStructure;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\PositionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PositionController extends Controller
{
    public function index(Request $request, OrgStructure $structure): View
    {
        return view('organization.positions.index', [
            'positions' => $structure->paginatePositions(25, $request->string('unit')->toString() ?: null),
            ...$structure->positionFormOptions(),
        ]);
    }

    public function store(PositionRequest $request, SavePosition $save): RedirectResponse
    {
        $position = $save->handle(new Position, $request->validated(), $request->user());

        return to_route('positions.index')->with('status', __('Jabatan :name dibuat.', ['name' => $position->name]));
    }

    public function edit(Position $position, OrgStructure $structure): View
    {
        return view('organization.positions.edit', [
            'position' => $position->load(['orgUnit', 'parentPosition', 'grade']),
            ...$structure->positionFormOptions(),
        ]);
    }

    public function update(PositionRequest $request, Position $position, SavePosition $save): RedirectResponse
    {
        $save->handle($position, $request->validated(), $request->user());

        return to_route('positions.index')->with('status', __('Jabatan :name diperbarui.', ['name' => $position->name]));
    }
}
