<?php

namespace App\Http\Middleware\Api;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AssignRequestId
{
    public const HEADER = 'X-Request-ID';

    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->header(self::HEADER) ?: (string) Str::ulid();
        $request->attributes->set('request_id', $id);

        if (class_exists(\Sentry\SentrySdk::class) && app()->bound('sentry')) {
            try {
                \Sentry\configureScope(fn (\Sentry\State\Scope $scope) => $scope->setTag('request_id', $id));
            } catch (\Throwable) {
                // ignore
            }
        }

        $response = $next($request);
        $response->headers->set(self::HEADER, $id);

        return $response;
    }
}
