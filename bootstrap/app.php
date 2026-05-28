<?php

use App\Exceptions\ApiException;
use App\Http\Middleware\Api\AdminApiStack;
use App\Http\Middleware\Api\PartnerApiStack;
use App\Http\Middleware\Api\PortalApiStack;
use App\Http\Middleware\Api\PublicApiStack;
use App\Http\Middleware\Api\WebhookStack;
use App\Http\Middleware\DetectLocale;
use App\Http\Middleware\RegisterHeartbeat;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        then: function () {
            Route::middleware(['api', AdminApiStack::class])
                ->prefix('api/admin/v1/{brand}')
                ->name('api.admin.v1.')
                ->group(base_path('routes/api/admin.php'));

            Route::middleware(['api', PublicApiStack::class])
                ->prefix('api/portal/v1/{brand}')
                ->name('api.portal.v1.public.')
                ->group(base_path('routes/api/portal-public.php'));

            Route::middleware(['api', PortalApiStack::class])
                ->prefix('api/portal/v1/{brand}')
                ->name('api.portal.v1.')
                ->group(base_path('routes/api/portal.php'));

            Route::middleware(['api', PartnerApiStack::class])
                ->prefix('api/partner/v1/{brand}')
                ->name('api.partner.v1.')
                ->group(base_path('routes/api/partner.php'));

            Route::middleware(['api', WebhookStack::class])
                ->prefix('webhooks')
                ->name('webhooks.')
                ->group(base_path('routes/webhooks.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            DetectLocale::class,
            RegisterHeartbeat::class,
        ]);

        $middleware->alias([
            'throttle' => ThrottleRequests::class,
        ]);

        $middleware->trustProxies(
            at: env('TRUSTED_PROXIES', '*'),
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ApiException $e, Request $request) {
            return $e->toResponse($request);
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*', 'webhooks/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiException::fromException($e)->toResponse($request);
        });
    })->create();
