<?php

namespace Tests\Feature\Activities;

use App\Actions\Activities\CreateReminderAction;
use App\Actions\Activities\CreateTaskAction;
use App\Actions\Activities\LogNoteAction;
use App\Models\Lead;
use Livewire\Livewire;
use Tests\TestCase;

class SubjectTimelineComponentTest extends TestCase
{
    public function test_aggregates_notes_reminders_tasks_for_subject(): void
    {
        $this->actingAs($this->superAdmin);

        $lead = Lead::create([
            'brand_id' => $this->brand->getKey(),
            'email' => 'timeline@test.test',
        ]);

        app(LogNoteAction::class)->execute($lead, $this->superAdmin, '<p>note one</p>');
        app(CreateReminderAction::class)->execute($lead, $this->superAdmin, 'Call back', now()->addDay());
        app(CreateTaskAction::class)->execute($lead, $this->superAdmin, 'Follow up');

        $component = Livewire::test('subject-timeline', [
            'subjectType' => Lead::class,
            'subjectId' => $lead->getKey(),
        ]);

        $items = $component->get('items');

        $types = collect($items)->pluck('type')->all();
        $this->assertContains('note', $types);
        $this->assertContains('reminder', $types);
        $this->assertContains('task', $types);
    }

    public function test_type_filter_narrows_results(): void
    {
        $this->actingAs($this->superAdmin);

        $lead = Lead::create([
            'brand_id' => $this->brand->getKey(),
            'email' => 'filter@test.test',
        ]);

        app(LogNoteAction::class)->execute($lead, $this->superAdmin, '<p>note</p>');
        app(CreateTaskAction::class)->execute($lead, $this->superAdmin, 'Task');

        $component = Livewire::test('subject-timeline', [
            'subjectType' => Lead::class,
            'subjectId' => $lead->getKey(),
        ]);

        $component->call('toggleType', 'task');

        $items = collect($component->get('items'));
        $this->assertEmpty($items->where('type', 'task'));
        $this->assertNotEmpty($items->where('type', 'note'));
    }

    public function test_subject_isolation(): void
    {
        $this->actingAs($this->superAdmin);

        $leadA = Lead::create(['brand_id' => $this->brand->getKey(), 'email' => 'a@test.test']);
        $leadB = Lead::create(['brand_id' => $this->brand->getKey(), 'email' => 'b@test.test']);

        app(LogNoteAction::class)->execute($leadA, $this->superAdmin, '<p>A note</p>');
        app(LogNoteAction::class)->execute($leadB, $this->superAdmin, '<p>B note</p>');

        $component = Livewire::test('subject-timeline', [
            'subjectType' => Lead::class,
            'subjectId' => $leadA->getKey(),
        ]);

        $notes = collect($component->get('items'))->where('type', 'note');
        $this->assertCount(1, $notes);
    }
}
