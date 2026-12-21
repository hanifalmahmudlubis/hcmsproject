<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman kerangka (Tahap 1). Pakai:
 * Route::get('/x', StubPageController::class)->defaults('feature', 'leave')->defaults('title', 'Cuti')->name('x');
 */
class StubPageController extends Controller
{
    public function __invoke(Request $request): View
    {
        $defaults = $request->route()?->defaults ?? [];

        return view('stub', [
            'feature' => $defaults['feature'] ?? 'system',
            'title' => __($defaults['title'] ?? 'Dalam pengembangan'),
            'description' => isset($defaults['description']) ? __($defaults['description']) : null,
        ]);
    }
}
