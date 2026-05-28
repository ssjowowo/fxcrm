<?php

namespace App\Http\Middleware\Api;

use App\Exceptions\ApiException;
use App\Http\ApiErrorCode;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyKey
{
    public const HEADER = 'Idempotency-Key';

    public const TTL_HOURS = 24;

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            return $next($request);
        }

        $key = $request->header(self::HEADER);
        if (! $key) {
            return $next($request);
        }

        $cacheKey = $this->cacheKey($request, $key);
        $payloadHash = sha1((string) $request->getContent());

        $cached = Cache::get($cacheKey);
        if ($cached) {
            if (($cached['payload_hash'] ?? null) !== $payloadHash) {
                throw new ApiException(ApiErrorCode::IDEMPOTENCY_CONFLICT, 'Idempotency-Key reused with a different request body.');
            }

            return response()->json($cached['body'], $cached['status'])
                ->withHeaders($cached['headers'] ?? [])
                ->header('Idempotent-Replay', 'true');
        }

        $response = $next($request);

        if ($response->getStatusCode() < 500) {
            Cache::put($cacheKey, [
                'payload_hash' => $payloadHash,
                'status' => $response->getStatusCode(),
                'body' => json_decode($response->getContent() ?: 'null', true),
                'headers' => [
                    'Content-Type' => $response->headers->get('Content-Type'),
                ],
            ], now()->addHours(self::TTL_HOURS));
        }

        return $response;
    }

    private function cacheKey(Request $request, string $key): string
    {
        $userId = $request->user()?->getAuthIdentifier() ?? 'guest';

        return "idempotency:{$userId}:".sha1($request->path().':'.$key);
    }
}
