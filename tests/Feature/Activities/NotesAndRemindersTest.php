<?php

namespace Tests\Feature\Activities;

use App\Actions\Activities\CreateReminderAction;
use App\Actions\Activities\CreateTaskAction;
use App\Actions\Activities\LogNoteAction;
use App\Models\Lead;
use App\Models\Task;
use Tests\TestCase;

class NotesAndRemindersTest extends TestCase
{
    public function test_log_note_writes_row_and_system_event(): void
    {
        $lead = Lead::create([
            'brand_id' => $this->brand->getKey(),
            'email' => 'note@test.test',
        ]);

        $note = app(LogNoteAction::class)->execute($lead, $this->superAdmin, '<p>First contact</p>', pinned: true);

        $this->assertNotNull($note->pinned_at);
        $this->assertSame('<p>First contact</p>', $note->body);
        $this->assertSame($lead->getKey(), $note->subject_id);
        $this->assertDatabaseHas('system_events', ['event_code' => 'note.created']);
    }

    public function test_reminder_assigned_to_self_when_not_specified(): void
    {
        $lead = Lead::create([
            'brand_id' => $this->brand->getKey(),
            'email' => 'rem@test.test',
        ]);

        $reminder = app(CreateReminderAction::class)->execute(
            $lead,
            $this->superAdmin,
            'Call back tomorrow',
            now()->addDay(),
        );

        $this->assertSame($this->superAdmin->getKey(), $reminder->assigned_to_user_id);
    }

    public function test_task_state_machine_allows_valid_transitions(): void
    {
        $lead = Lead::create([
            'brand_id' => $this->brand->getKey(),
            'email' => 't@test.test',
        ]);

        $task = app(CreateTaskAction::class)->execute($lead, $this->superAdmin, 'Follow up');

        $this->actingAs($this->superAdmin);

        $task->transitionTo('in_progress');
        $this->assertSame('in_progress', $task->fresh()->status);

        $task->transitionTo('done');
        $this->assertSame('done', $task->fresh()->status);
        $this->assertNotNull($task->fresh()->completed_at);
    }

    public function test_task_rejects_invalid_transition(): void
    {
        $lead = Lead::create(['brand_id' => $this->brand->getKey(), 'email' => 't2@test.test']);
        $task = app(CreateTaskAction::class)->execute($lead, $this->superAdmin, 'Pending');

        $this->expectException(\DomainException::class);
        $task->transitionTo('done');
    }
}
