<?php

namespace Tests\Feature\Forms;

use App\Filament\Resources\Forms\Pages\CreateForm;
use App\Filament\Resources\Forms\Pages\EditForm;
use App\Models\Form;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

class FormBuilderConfigTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);
    }

    public function test_builder_persists_options_config_and_validation(): void
    {
        Livewire::test(CreateForm::class)
            ->fillForm([
                'code' => 'cfg_form',
                'name' => ['en' => 'Config Form'],
                'field_definitions_json' => [
                    [
                        'field_code' => 'experience',
                        'type' => 'select',
                        'label' => ['en' => 'Experience'],
                        'is_required' => true,
                        'options' => [
                            ['value' => 'beginner', 'label' => 'Beginner'],
                            ['value' => 'advanced', 'label' => 'Advanced'],
                        ],
                        'validation_rules_json' => ['min' => '1'],
                        'mapping' => 'col:first_name',
                        'position' => 0,
                    ],
                    [
                        'field_code' => 'age',
                        'type' => 'number',
                        'label' => ['en' => 'Age'],
                        'is_required' => false,
                        'config' => ['step' => '1'],
                        'validation_rules_json' => ['min' => '18', 'max' => '120'],
                        'position' => 1,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $form = Form::query()->where('code', 'cfg_form')->firstOrFail();
        $fields = collect($form->field_definitions_json)->keyBy('field_code');

        $this->assertSame('beginner', $fields['experience']['options'][0]['value']);
        $this->assertSame('col:first_name', $fields['experience']['mapping']);
        $this->assertSame('18', $fields['age']['validation_rules_json']['min']);
        $this->assertSame('1', $fields['age']['config']['step']);
    }

    public function test_edit_page_renders_for_form_with_structure(): void
    {
        $form = Form::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'code' => 'structured_form',
            'field_definitions_json' => [
                ['field_code' => 'first_name', 'type' => 'text', 'label' => ['en' => 'First name'], 'position' => 0],
                ['field_code' => 'city', 'type' => 'text', 'label' => ['en' => 'City'], 'position' => 1],
            ],
            'structure_json' => ['steps' => [
                ['label' => 'Identity', 'sections' => [['label' => 'Name', 'columns' => 2, 'fields' => ['first_name']]]],
                ['label' => 'Location', 'sections' => [['label' => 'Where', 'columns' => 2, 'fields' => ['city']]]],
            ]],
        ]);

        Livewire::test(EditForm::class, ['record' => $form->getKey()])
            ->assertSuccessful();
    }

    public function test_duplicate_field_codes_are_rejected(): void
    {
        Livewire::test(CreateForm::class)
            ->fillForm([
                'code' => 'dup_form',
                'name' => ['en' => 'Dup Form'],
                'field_definitions_json' => [
                    ['field_code' => 'same', 'type' => 'text', 'label' => ['en' => 'One'], 'position' => 0],
                    ['field_code' => 'same', 'type' => 'text', 'label' => ['en' => 'Two'], 'position' => 1],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors();

        $this->assertDatabaseMissing('forms', ['code' => 'dup_form']);
    }
}
