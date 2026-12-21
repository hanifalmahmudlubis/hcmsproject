<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\System\Actions\IntegrationTokens;
use App\Http\Controllers\Controller;
use App\Http\Requests\System\IntegrationTokenRequest;
use App\Support\Rbac;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pengaturan > Token API. Otorisasi: can:system.configure di route. */
class IntegrationTokenController extends Controller
{
    public function __construct(private readonly IntegrationTokens $tokens) {}

    public function index(): View
    {
        return view('settings.api-tokens.index', [
            'tokens' => $this->tokens->list(),
            'abilities' => Rbac::INTEGRATION_ABILITIES,
            'defaultDays' => config('hcms.system.integration_token_days'),
        ]);
    }

    public function store(IntegrationTokenRequest $request): RedirectResponse
    {
        $new = $this->tokens->issue($request->validated('name'), $request->validated('abilities'), $request->days(), $request->user());

        // Flash sekali: hilang setelah request berikutnya, tidak disimpan di DB dalam bentuk plaintext.
        return to_route('settings.api-tokens.index')->with('plain_token', $new->plainTextToken)
            ->with('status', __('Token :name dibuat. Salin sekarang — token tidak akan ditampilkan lagi.', ['name' => $request->validated('name')]));
    }

    public function destroy(Request $request, string $token): RedirectResponse
    {
        $this->tokens->revoke($this->tokens->find($token), $request->user());

        return to_route('settings.api-tokens.index')->with('status', __('Token dicabut.'));
    }
}
