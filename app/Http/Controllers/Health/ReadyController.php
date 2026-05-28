<?php

namespace App\Http\Controllers\Health;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class ReadyController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $db = $this->ping(fn () => DB::connection()->getPdo() !== null);
        $redis = $this->ping(fn () => Redis::ping() !== false);

        $ok = $db && $redis;

        return response()->json([
            'status' => $ok ? 'ready' : 'not-ready',
            'checks' => [
                'database' => $db ? 'ok' : 'fail',
                'redis' => $redis ? 'ok' : 'fail',
            ],
        ], $ok ? 200 : 503);
    }

    private function ping(callable $callback): bool
    {
        try {
            return (bool) $callback();
        } catch (\Throwable) {
            return false;
        }
    }
}
