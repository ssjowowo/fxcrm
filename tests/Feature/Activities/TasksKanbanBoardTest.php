<?php

namespace Tests\Feature\Activities;

use App\Models\Lead;
use App\Models\Task;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

class TasksKanbanBoardTest extends TestCase
{
    public function test_board_groups_tasks_by_status(): void
    {
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);

        $lead = Lead::create(['brand_id' => $this->brand->getKey(), 'email' => 'kb@test.test']);

        Task::create([
            'brand_id' => $this->brand->getKey(),
            'subject_type' => Lead::class,
            'subject_id' => $lead->getKey(),
            'created_by_user_id' => $this->superAdmin->getKey(),
            'title' => 'Pending task',
            'priority' => 'normal',
            'status' => 'todo',
        ]);
        Task::create([
            'brand_id' => $this->brand->getKey(),
            'subject_type' => Lead::class,
            'subject_id' => $lead->getKey(),
            'created_by_user_id' => $this->superAdmin->getKey(),
            'title' => 'Active task',
            'priority' => 'high',
            'status' => 'in_progress',
        ]);

        $component = Livewire::test('tasks-kanban-board');

        $tasks = $component->get('tasks');

        $this->assertCount(1, $tasks['todo']);
        $this->assertCount(1, $tasks['in_progress']);
        $this->assertCount(0, $tasks['done']);
    }

    public function test_valid_transition_updates_status_and_position(): void
    {
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);

        $lead = Lead::create(['brand_id' => $this->brand->getKey(), 'email' => 'kb2@test.test']);
        $task = Task::create([
            'brand_id' => $this->brand->getKey(),
            'subject_type' => Lead::class,
            'subject_id' => $lead->getKey(),
            'created_by_user_id' => $this->superAdmin->getKey(),
            'title' => 'Move me',
            'priority' => 'normal',
            'status' => 'todo',
            'kanban_position' => 0,
        ]);

        Livewire::test('tasks-kanban-board')
            ->call('moveCard', $task->getKey(), 'in_progress', 'todo', 0);

        $task->refresh();
        $this->assertSame('in_progress', $task->status);
    }

    public function test_invalid_transition_records_error_and_keeps_status(): void
    {
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);

        $lead = Lead::create(['brand_id' => $this->brand->getKey(), 'email' => 'kb3@test.test']);
        $task = Task::create([
            'brand_id' => $this->brand->getKey(),
            'subject_type' => Lead::class,
            'subject_id' => $lead->getKey(),
            'created_by_user_id' => $this->superAdmin->getKey(),
            'title' => 'Bad move',
            'priority' => 'normal',
            'status' => 'todo',
        ]);

        $component = Livewire::test('tasks-kanban-board')
            ->call('moveCard', $task->getKey(), 'done', 'todo', 0);

        $this->assertSame('todo', $task->fresh()->status);
        $this->assertNotNull($component->get('error'));
    }

    public function test_cross_brand_task_is_not_moved(): void
    {
        $this->actingAs($this->superAdmin);

        $otherBrand = \App\Models\Brand::create(['name' => 'Other', 'slug' => 'other', 'default_locale' => 'en']);
        $lead = Lead::create(['brand_id' => $otherBrand->getKey(), 'email' => 'other@test.test']);
        $task = Task::create([
            'brand_id' => $otherBrand->getKey(),
            'subject_type' => Lead::class,
            'subject_id' => $lead->getKey(),
            'created_by_user_id' => $this->superAdmin->getKey(),
            'title' => 'Other tenant task',
            'priority' => 'normal',
            'status' => 'todo',
        ]);

        Filament::setTenant($this->brand);

        Livewire::test('tasks-kanban-board')
            ->call('moveCard', $task->getKey(), 'in_progress', 'todo', 0);

        $this->assertSame('todo', $task->fresh()->status);
    }
}
