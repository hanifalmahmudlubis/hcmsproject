<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\System\Actions\UpdateCompanySettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\System\CompanySettingsRequest;
use App\Support\CompanySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Pengaturan > Perusahaan. Otorisasi: can:system.configure di route. */
class CompanySettingsController extends Controller
{
    public function edit(CompanySettings $settings): View
    {
        return view('settings.company', ['company' => collect(['name', 'short_name', 'address', 'npwp', 'primary_color'])
            ->mapWithKeys(fn (string $k) => [$k => $settings->get($k)])]);
    }

    public function update(CompanySettingsRequest $request, UpdateCompanySettings $update): RedirectResponse
    {
        $update->handle($request->validated(), $request->user());

        return to_route('settings.company')->with('status', __('Identitas perusahaan disimpan.'));
    }
}
