<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Employee\Actions\ImportEmployees;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\ImportEmployeesRequest;
use Illuminate\Http\JsonResponse;

/** Sinkron & all-or-nothing; error per baris → 422 IMPORT_INVALID (details.rows). */
class EmployeeImportController extends Controller
{
    public function __invoke(ImportEmployeesRequest $request, ImportEmployees $import): JsonResponse
    {
        $file = $request->file('file');
        $created = $import->handle($file->getRealPath(), $request->user(), $file->getClientOriginalName());

        return response()->json(['data' => ['created' => $created]], 201);
    }
}
