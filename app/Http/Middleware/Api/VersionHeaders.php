<?php

namespace App\Http\Middleware\Api;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VersionHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('API-Version', 'v1');

        $route = $request->route();
        $deprecatedAt = $route?->defaults['deprecated_at'] ?? null;
        $sunsetAt = $route?->defaults['sunset_at'] ?? null;

        if ($deprecatedAt) {
            $response->headers->set('Deprecation', $deprecatedAt);
        }

        if ($sunsetAt) {
            $response->headers->set('Sunset', $sunsetAt);
        }

        return $response;
    }
}
