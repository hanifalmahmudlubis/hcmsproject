<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Organization\Services\OrgStructure;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Bagan organisasi per unit (FR-ORG-04). Default: unit akar pertama. */
class OrgChartController extends Controller
{
    public function __invoke(Request $request, OrgStructure $structure): View
    {
        $units = $structure->units();
        $unit = $units->firstWhere('code', $request->string('unit')->toString())
            ?? $units->firstWhere('parent_id', null) ?? $units->first();

        return view('organization.chart', [
            'units' => $units,
            'unit' => $unit,
            'roots' => $unit ? $structure->positionTree($unit) : collect(),
        ]);
    }
}
