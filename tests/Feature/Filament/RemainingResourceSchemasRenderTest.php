<?php

namespace Tests\Feature\Filament;

use App\Models\Call;
use App\Models\Client;
use App\Models\CustomField;
use App\Models\Jurisdiction;
use App\Models\SystemEvent;
use App\Models\Task;
use App\Models\Team;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

class RemainingResourceSchemasRenderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);
    }

    public function test_changed_create_forms_render(): void
    {
        $pages = [
            \App\Filament\Resources\Calls\Pages\CreateCall::class,
            \App\Filament\Resources\Tasks\Pages\CreateTask::class,
            \App\Filament\Resources\Notes\Pages\CreateNote::class,
            \App\Filament\Resources\Reminders\Pages\CreateReminder::class,
            \App\Filament\Resources\AddressValidationConfigurations\Pages\CreateAddressValidationConfiguration::class,
            \App\Filament\Resources\Jurisdictions\Pages\CreateJurisdiction::class,
            \App\Filament\Resources\Teams\Pages\CreateTeam::class,
        ];

        $results = [];
        foreach ($pages as $page) {
            try {
                Livewire::test($page)->assertSuccessful();
                $results[class_basename($page)] = 'ok';
            } catch (\Throwable $e) {
                $results[class_basename($page)] = 'FAIL: '.substr($e->getMessage(), 0, 80);
            }
        }

        $this->assertSame([], array_filter($results, fn ($r) => $r !== 'ok'), json_encode($results, JSON_PRETTY_PRINT));
    }

    public function test_changed_infolists_render(): void
    {
        $brandId = $this->brand->getKey();
        $client = Client::factory()->create(['brand_id' => $brandId]);

        $call = Call::create([
            'brand_id' => $brandId,
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
            'agent_user_id' => $this->superAdmin->getKey(),
            'direction' => 'outbound',
            'started_at' => now()->subHour(),
            'ended_at' => now(),
            'outcome' => 'connected',
            'summary' => 'Demo',
        ]);
        $task = Task::create([
            'brand_id' => $brandId,
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
            'created_by_user_id' => $this->superAdmin->getKey(),
            'title' => 'Follow up',
            'priority' => 'high',
            'status' => 'todo',
        ]);
        $avc = \App\Models\AddressValidationConfiguration::create([
            'brand_id' => $brandId,
            'provider_code' => 'null',
            'display_name' => 'Test',
            'is_active' => true,
        ]);
        $jur = Jurisdiction::create(['brand_id' => $brandId, 'code' => 'gb', 'display_name' => 'United Kingdom']);
        $team = Team::create(['brand_id' => $brandId, 'name' => 'Sales', 'is_active' => true]);
        $field = CustomField::create([
            'brand_id' => $brandId,
            'model_type' => Client::class,
            'code' => 'demo_field',
            'label_translatable_json' => ['en' => 'Demo'],
            'type' => 'text',
            'is_active' => true,
            'position' => 0,
            'section' => 'custom_fields',
            'column_span' => 2,
        ]);

        $views = [
            'ViewCall' => [\App\Filament\Resources\Calls\Pages\ViewCall::class, $call->getKey()],
            'ViewTask' => [\App\Filament\Resources\Tasks\Pages\ViewTask::class, $task->getKey()],
            'ViewAVC' => [\App\Filament\Resources\AddressValidationConfigurations\Pages\ViewAddressValidationConfiguration::class, $avc->getKey()],
            'ViewJurisdiction' => [\App\Filament\Resources\Jurisdictions\Pages\ViewJurisdiction::class, $jur->getKey()],
            'ViewTeam' => [\App\Filament\Resources\Teams\Pages\ViewTeam::class, $team->getKey()],
            'ViewUser' => [\App\Filament\Resources\Users\Pages\ViewUser::class, $this->superAdmin->getKey()],
            'ViewCustomField' => [\App\Filament\Resources\CustomFields\Pages\ViewCustomField::class, $field->getKey()],
        ];

        $results = [];
        foreach ($views as $name => [$page, $id]) {
            try {
                Livewire::test($page, ['record' => $id])->assertSuccessful();
                $results[$name] = 'ok';
            } catch (\Throwable $e) {
                $results[$name] = 'FAIL: '.substr($e->getMessage(), 0, 80);
            }
        }

        $this->assertSame([], array_filter($results, fn ($r) => $r !== 'ok'), json_encode($results, JSON_PRETTY_PRINT));
    }

    public function test_system_event_form_renders_on_edit(): void
    {
        $event = SystemEvent::create([
            'brand_id' => $this->brand->getKey(),
            'subject_type' => 'system',
            'subject_id' => 0,
            'event_code' => 'demo.event',
            'context_json' => ['a' => 1],
            'occurred_at' => now(),
        ]);

        Livewire::test(\App\Filament\Resources\SystemEvents\Pages\EditSystemEvent::class, ['record' => $event->getKey()])
            ->assertSuccessful();
    }
}
