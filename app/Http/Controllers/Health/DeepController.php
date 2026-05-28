<?php

namespace App\Http\Controllers\Health;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Spatie\Health\ResultStores\ResultStore;

class DeepController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            $store = app(ResultStore::class);
            $latest = $store->latestResults();
        } catch (\Throwable) {
            $latest = null;
        }

        $checks = $latest
            ? collect($latest->storedCheckResults)->map(fn ($result) => [
                'name' => $result->name,
                'label' => $result->label,
                'status' => $result->status,
                'short_summary' => $result->shortSummary,
            ])->all()
            : [];

        $status = $latest?->containsFailingCheck() ? 503 : 200;

        return response()->json([
            'status' => $status === 200 ? 'healthy' : 'unhealthy',
            'checks' => $checks,
            'recorded_at' => $latest?->finishedAt?->toIso8601String(),
        ], $status);
    }
}
