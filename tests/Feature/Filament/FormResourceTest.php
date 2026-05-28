<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Forms\Pages\CreateForm;
use App\Filament\Resources\Forms\Pages\ListForms;
use App\Models\Form;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

class FormResourceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);
    }

    public function test_admin_can_create_form_with_fields(): void
    {
        Livewire::test(CreateForm::class)
            ->fillForm([
                'code' => 'kyc_info',
                'name' => ['en' => 'KYC Info'],
                'field_definitions_json' => [
                    ['field_code' => 'full_name', 'type' => 'text', 'label' => ['en' => 'Full name'], 'is_required' => true, 'validation_rules_json' => [], 'position' => 0],
                    ['field_code' => 'id_doc', 'type' => 'file', 'label' => ['en' => 'ID document'], 'is_required' => true, 'validation_rules_json' => [], 'position' => 1],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('forms', [
            'brand_id' => $this->brand->getKey(),
            'code' => 'kyc_info',
            'status' => 'draft',
        ]);
    }

    public function test_publish_action_sets_status(): void
    {
        $form = Form::factory()->create(['brand_id' => $this->brand->getKey(), 'status' => 'draft']);

        Livewire::test(ListForms::class)
            ->callAction(TestAction::make('publish')->table($form));

        $this->assertSame('published', $form->fresh()->status);
    }

    public function test_resource_is_tenant_scoped(): void
    {
        $this->assertTrue(\App\Filament\Resources\Forms\FormResource::isScopedToTenant());
    }
}
