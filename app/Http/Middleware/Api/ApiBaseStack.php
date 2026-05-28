<?php

namespace App\Http\Middleware\Api;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

class ApiBaseStack
{
    /** @return array<int, class-string|string> */
    public function middleware(): array
    {
        return [
            AssignRequestId::class,
            ThrottleRequests::class.':api',
            VersionHeaders::class,
            IdempotencyKey::class,
            LogRequestResponse::class,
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
