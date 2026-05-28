<?php

namespace Tests\Feature\Health;

use App\Http\Middleware\RegisterHeartbeat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HeartbeatMiddlewareTest extends TestCase
{
    public function test_first_request_writes_heartbeat_row(): void
    {
        Cache::flush();

        $middleware = new RegisterHeartbeat;
        $middleware->handle(Request::create('/'), fn ($r) => response('ok'));

        $this->assertDatabaseHas('container_heartbeats', [
            'container_role' => env('CONTAINER_ROLE', 'web'),
        ]);
    }

    public function test_second_request_within_window_does_not_double_write(): void
    {
        Cache::flush();

        $middleware = new RegisterHeartbeat;
        $middleware->handle(Request::create('/'), fn ($r) => response('ok'));
        $middleware->handle(Request::create('/'), fn ($r) => response('ok'));

        $count = DB::table('container_heartbeats')
            ->where('container_role', env('CONTAINER_ROLE', 'web'))
            ->count();

        $this->assertSame(1, $count);
    }
}
