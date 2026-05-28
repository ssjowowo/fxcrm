<?php

namespace App\Actions\Activities;

use App\Models\Call;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class LogCallAction
{
    public function __construct(
        private readonly RecordSystemEventAction $recordSystemEvent,
    ) {
    }

    public function execute(
        Model $subject,
        User $agent,
        string $direction,
        string $outcome,
        CarbonInterface $startedAt,
        ?CarbonInterface $endedAt = null,
        ?string $summary = null,
    ): Call {
        $call = Call::create([
            'brand_id' => $subject->brand_id ?? $agent->brands->first()?->getKey(),
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'agent_user_id' => $agent->getKey(),
            'direction' => $direction,
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
            'outcome' => $outcome,
            'summary' => $summary,
        ]);

        $this->recordSystemEvent->record(
            eventCode: 'call.logged',
            subject: $subject,
            actor: $agent,
            context: [
                'call_id' => $call->getKey(),
                'direction' => $direction,
                'outcome' => $outcome,
            ],
        );

        return $call;
    }
}
