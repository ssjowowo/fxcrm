<?php

namespace App\Http\Middleware\Api;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stack for public, unauthenticated endpoints (e.g. lead capture).
 * No auth middleware, but everything else from ApiBaseStack runs.
 */
class PublicApiStack
{
    /** @return array<int, class-string|string> */
    public function middleware(): array
    {
        return [
            AssignRequestId::class,
            ThrottleRequests::class.':lead_capture',
            VersionHeaders::class,
            LogRequestResponse::class,
            ResolveBrandContext::class,
        ];
    }

    public function handle(Request $request, Closure $next): Response
    {
        return app(Pipeline::class)
            ->send($request)
            ->through($this->middleware())
            ->then(fn (Request $req) => $next($req));
    }
}
