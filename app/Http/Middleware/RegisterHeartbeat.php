<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RegisterHeartbeat
{
    public const THROTTLE_SECONDS = 30;

    public function handle(Request $request, Closure $next): Response
    {
        $role = (string) env('CONTAINER_ROLE', 'web');
        $instance = $this->instanceId();
        $cacheKey = "heartbeat:{$role}:{$instance}";

        if (! Cache::has($cacheKey)) {
            try {
                DB::table('container_heartbeats')->updateOrInsert(
                    ['container_role' => $role, 'instance_id' => $instance],
                    [
                        'last_seen_at' => now(),
                        'metadata_json' => json_encode([
                            'hostname' => gethostname() ?: null,
                            'pid' => getmypid(),
                        ]),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ],
                );
            } catch (\Throwable) {
                // Best-effort. Don't break the request.
            }
            Cache::put($cacheKey, true, self::THROTTLE_SECONDS);
        }

        return $next($request);
    }

    private function instanceId(): string
    {
        return (string) (env('HOSTNAME') ?: gethostname() ?: 'local');
    }
}
