<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Organization\Actions\SavePosition;
use App\Domain\Organization\Models\Position;
use App\Domain\Organization\Services\OrgStructure;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\PositionRequest;
use App\Http\Resources\Organization\PositionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PositionController extends Controller
{
    /** List berhalaman; filter opsional `filter[org_unit_code]`. */
    public function index(Request $request, OrgStructure $structure): AnonymousResourceCollection
    {
        return PositionResource::collection($structure->paginatePositions(
            $request->integer('per_page', 20),
            $request->string('filter.org_unit_code')->toString() ?: null,
        ));
    }

    public function store(PositionRequest $request, SavePosition $save): JsonResponse
    {
        $position = $save->handle(new Position, $request->validated(), $request->user());

        return PositionResource::make($this->present($position))->response()->setStatusCode(201);
    }

    public function update(PositionRequest $request, Position $position, SavePosition $save): PositionResource
    {
        return PositionResource::make($this->present($save->handle($position, $request->validated(), $request->user())));
    }

    private function present(Position $position): Position
    {
        app(OrgStructure::class)->withHolders([$position->load(['orgUnit', 'parentPosition', 'grade'])]);

        return $position;
    }
}
