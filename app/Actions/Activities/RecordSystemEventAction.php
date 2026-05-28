<?php

namespace App\Actions\Activities;

use App\Models\Brand;
use App\Models\SystemEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class RecordSystemEventAction
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function record(
        string $eventCode,
        ?Model $subject = null,
        ?Brand $brand = null,
        ?User $actor = null,
        array $context = [],
    ): SystemEvent {
        return SystemEvent::create([
            'brand_id' => $brand?->getKey() ?? $subject?->brand_id ?? (auth()->user()?->brands?->first()?->getKey()),
            'subject_type' => $subject ? $subject::class : 'system',
            'subject_id' => $subject?->getKey() ?? 0,
            'event_code' => $eventCode,
            'actor_user_id' => $actor?->getKey() ?? auth()->id(),
            'context_json' => $context,
            'occurred_at' => now(),
        ]);
    }
}
