<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Employee\Actions\ImportEmployees;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\ImportEmployeesRequest;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeImportController extends Controller
{
    public function create(): View
    {
        return view('employees.import.create', ['rowErrors' => [], 'summary' => null]);
    }

    public function store(ImportEmployeesRequest $request, ImportEmployees $import): RedirectResponse|Response
    {
        $file = $request->file('file');
        try {
            $created = $import->handle($file->getRealPath(), $request->user(), $file->getClientOriginalName());
        } catch (DomainError $e) {
            return response()->view('employees.import.create', ['rowErrors' => $e->details['rows'] ?? [], 'summary' => $e->getMessage()], $e->status);
        }

        return to_route('employees.import')->with('status', __(':count karyawan berhasil diimport.', ['count' => $created]));
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            echo implode(',', ImportEmployees::COLUMNS)."\n";
        }, 'template-import-karyawan.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
