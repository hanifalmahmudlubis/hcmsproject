<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Exceptions\DomainError;
use Illuminate\Http\Request;

/**
 * Endpoint API kerangka (Tahap 1): selalu 501 NOT_IMPLEMENTED setelah auth & permission lolos.
 * Pakai: Route::get(...)->defaults('feature', 'leave'). Diganti controller nyata di tahap modulnya.
 */
class NotImplementedController extends Controller
{
    public function __invoke(Request $request): never
    {
        $feature = (string) $request->route()?->defaults['feature'];

        throw DomainError::notImplemented(__(config("hcms.features.$feature.label", $feature)));
    }
}
