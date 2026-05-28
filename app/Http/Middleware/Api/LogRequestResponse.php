<?php

namespace App\Http\Middleware\Api;

use App\Support\Observability\PiiAttributeScrubber;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogRequestResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $sampleRate = (float) config('logging.api_sampling_rate', 0.1);
        $shouldLog = mt_rand() / mt_getrandmax() < $sampleRate;

        $response = $next($request);

        if (! $shouldLog) {
            return $response;
        }

        try {
            Log::channel('json')->info('api.request', PiiAttributeScrubber::scrub([
                'request_id' => $request->attributes->get('request_id'),
                'method' => $request->method(),
                'path' => $request->path(),
                'status' => $response->getStatusCode(),
                'brand' => $request->attributes->get('brand')?->slug,
                'user_id' => $request->user()?->getAuthIdentifier(),
                'headers' => $request->headers->all(),
                'query' => $request->query->all(),
            ]));
        } catch (\Throwable) {
            // never fail the request because of logging
        }

        return $response;
    }
}
