<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\System\Actions\AuditLogQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\System\AuditLogFilterRequest;
use App\Http\Resources\System\AuditLogResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Otorisasi: can:audit.view di route. */
class AuditLogController extends Controller
{
    public function index(AuditLogFilterRequest $request, AuditLogQuery $query): AnonymousResourceCollection
    {
        return AuditLogResource::collection($query->search($request->validated()));
    }
}
