<?php

namespace Tests\Feature\Activities;

use App\Actions\Activities\RecordSystemEventAction;
use App\Models\Lead;
use App\Models\SystemEvent;
use Tests\TestCase;

class SystemEventsTest extends TestCase
{
    public function test_record_system_event_writes_row_with_context(): void
    {
        $lead = Lead::create([
            'brand_id' => $this->brand->getKey(),
            'email' => 'sysev@test.test',
        ]);

        $this->actingAs($this->superAdmin);

        app(RecordSystemEventAction::class)->record(
            eventCode: 'lead.updated',
            subject: $lead,
            brand: $this->brand,
            actor: $this->superAdmin,
            context: ['note' => 'manual edit'],
        );

        $event = SystemEvent::query()
            ->where('event_code', 'lead.updated')
            ->where('subject_id', $lead->getKey())
            ->first();

        $this->assertNotNull($event);
        $this->assertSame($this->superAdmin->getKey(), $event->actor_user_id);
        $this->assertSame(['note' => 'manual edit'], $event->context_json);
        $this->assertNotNull($event->occurred_at);
    }

    public function test_system_events_are_append_only(): void
    {
        $this->assertFalse(SystemEvent::query()->getModel()->timestamps);
    }
}
