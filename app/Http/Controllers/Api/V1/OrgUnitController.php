<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Organization\Actions\SaveOrgUnit;
use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Organization\Services\OrgStructure;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\OrgUnitRequest;
use App\Http\Resources\Organization\OrgUnitResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrgUnitController extends Controller
{
    /** Pohon unit bersarang (docs/08 `GET /org-units?tree=1`). */
    public function index(OrgStructure $structure): AnonymousResourceCollection
    {
        return OrgUnitResource::collection($structure->unitTree());
    }

    public function store(OrgUnitRequest $request, SaveOrgUnit $save): JsonResponse
    {
        $unit = $save->handle(new OrgUnit, $request->validated(), $request->user());

        return OrgUnitResource::make($unit->load('parent'))->response()->setStatusCode(201);
    }

    public function update(OrgUnitRequest $request, OrgUnit $orgUnit, SaveOrgUnit $save): OrgUnitResource
    {
        return OrgUnitResource::make($save->handle($orgUnit, $request->validated(), $request->user())->load('parent'));
    }
}
