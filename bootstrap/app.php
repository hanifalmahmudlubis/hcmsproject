<?php

use App\Http\Middleware\CheckTokenAbilities;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureTwoFactorEnrolled;
use App\Http\Middleware\RequireTokenAbility;
use App\Http\Middleware\SecurityHeaders;
use App\Support\Exceptions\DomainError;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [EnsureActiveUser::class, EnsureTwoFactorEnrolled::class]);
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'abilities' => CheckTokenAbilities::class,
            'ability' => CheckForAnyAbility::class,
            'token.scope' => RequireTokenAbility::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Format error API tunggal: {"error":{"code","message","details"}} — docs/08 §1.
        $error = fn (string $code, string $message, int $status, array $details = []): JsonResponse => response()->json([
            'error' => ['code' => $code, 'message' => $message, 'details' => (object) $details],
        ], $status);

        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        $exceptions->render(function (DomainError $e, Request $request) use ($error) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $error($e->errorCode, $e->getMessage(), $e->status, $e->details);
            }

            return null; // web: biarkan handler default (halaman error)
        });

        $exceptions->render(function (Throwable $e, Request $request) use ($error) {
            if (! $request->is('api/*')) {
                return null;
            }

            return match (true) {
                $e instanceof ValidationException => $error('VALIDATION_FAILED', __('Data yang dikirim tidak valid.'), 422, $e->errors()),
                $e instanceof AuthenticationException => $error('UNAUTHENTICATED', __('Sesi tidak valid atau token kedaluwarsa.'), 401),
                // 404 untuk data di luar scope agar keberadaan data tidak bocor (docs/09 §3).
                $e instanceof ModelNotFoundException, $e instanceof NotFoundHttpException => $error('NOT_FOUND', __('Data tidak ditemukan.'), 404),
                $e instanceof AuthorizationException, $e instanceof AccessDeniedHttpException => $error('FORBIDDEN', __('Anda tidak berhak melakukan aksi ini.'), 403),
                $e instanceof TooManyRequestsHttpException => $error('TOO_MANY_REQUESTS', __('Terlalu banyak permintaan. Coba lagi nanti.'), 429),
                $e instanceof HttpExceptionInterface => $error('HTTP_'.$e->getStatusCode(), $e->getMessage() ?: __('Permintaan tidak dapat diproses.'), $e->getStatusCode()),
                default => config('app.debug') ? null : $error('SERVER_ERROR', __('Terjadi kesalahan pada server.'), 500),
            };
        });
    })->create();
