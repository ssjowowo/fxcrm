<?php

namespace Tests\Feature\Api;

use App\Http\Middleware\Api\IdempotencyKey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class IdempotencyTest extends TestCase
{
    public function test_get_requests_bypass_idempotency_middleware(): void
    {
        Cache::flush();

        $middleware = new IdempotencyKey;
        $hit = 0;
        $response = $middleware->handle(
            Request::create('/api/admin/v1/default/health', 'GET'),
            function ($r) use (&$hit) { $hit++; return response()->json(['n' => $hit]); },
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(1, $hit);
    }

    public function test_replay_returns_cached_response_with_replay_header(): void
    {
        Cache::flush();
        $middleware = new IdempotencyKey;

        $invoked = 0;
        $next = function ($r) use (&$invoked) {
            $invoked++;

            return response()->json(['count' => $invoked]);
        };

        $req = Request::create('/api/admin/v1/default/things', 'POST', server: ['HTTP_IDEMPOTENCY_KEY' => 'abc123']);

        $first = $middleware->handle($req, $next);
        $second = $middleware->handle($req, $next);

        $this->assertSame(1, $invoked, 'next() should be invoked only once');
        $this->assertSame(200, $second->getStatusCode());
        $this->assertSame('true', $second->headers->get('Idempotent-Replay'));
    }

    public function test_reused_key_with_different_body_returns_conflict_envelope(): void
    {
        Cache::flush();
        $middleware = new IdempotencyKey;

        $next = fn ($r) => response()->json(['ok' => true]);

        $first = Request::create('/api/admin/v1/default/things', 'POST', content: '{"v":1}', server: ['HTTP_IDEMPOTENCY_KEY' => 'dup']);
        $middleware->handle($first, $next);

        $second = Request::create('/api/admin/v1/default/things', 'POST', content: '{"v":2}', server: ['HTTP_IDEMPOTENCY_KEY' => 'dup']);

        $this->expectException(\App\Exceptions\ApiException::class);
        $middleware->handle($second, $next);
    }
}
