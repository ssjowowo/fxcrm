<?php

namespace Tests\Feature\Forms;

use App\Models\Form;
use App\Services\Forms\FormFieldComponentBuilder;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Wizard;
use Tests\TestCase;

class FormFieldComponentBuilderTest extends TestCase
{
    public function test_flat_form_maps_each_type_to_a_component(): void
    {
        $form = new Form(['field_definitions_json' => [
            ['field_code' => 'name', 'type' => 'text', 'label' => ['en' => 'Name'], 'position' => 0],
            ['field_code' => 'experience', 'type' => 'select', 'label' => ['en' => 'Exp'], 'options' => [['value' => 'a', 'label' => 'A']], 'position' => 1],
            ['field_code' => 'doc', 'type' => 'file', 'label' => ['en' => 'Doc'], 'position' => 2],
            ['field_code' => 'residence', 'type' => 'address', 'label' => ['en' => 'Residence'], 'position' => 3],
        ]]);

        $components = FormFieldComponentBuilder::componentsFor($form);

        $this->assertCount(4, $components);
        $this->assertInstanceOf(Select::class, $components[1]);
        $this->assertSame('experience', $components[1]->getName());
        $this->assertInstanceOf(FileUpload::class, $components[2]);
        $this->assertInstanceOf(Fieldset::class, $components[3]);
    }

    public function test_structure_with_multiple_steps_returns_a_wizard(): void
    {
        $form = new Form([
            'field_definitions_json' => [
                ['field_code' => 'a', 'type' => 'text', 'label' => ['en' => 'A'], 'position' => 0],
                ['field_code' => 'b', 'type' => 'text', 'label' => ['en' => 'B'], 'position' => 1],
            ],
            'structure_json' => ['steps' => [
                ['label' => 'Step 1', 'sections' => [['label' => 'S1', 'columns' => 2, 'fields' => ['a']]]],
                ['label' => 'Step 2', 'sections' => [['label' => 'S2', 'columns' => 2, 'fields' => ['b']]]],
            ]],
        ]);

        $components = FormFieldComponentBuilder::componentsFor($form);

        $this->assertCount(1, $components);
        $this->assertInstanceOf(Wizard::class, $components[0]);
    }

    public function test_builder_handles_uuid_keyed_structure(): void
    {
        // Filament keys repeater items by UUID while editing; the builder must
        // tolerate associative (non-list) step/section arrays.
        $form = new Form([
            'field_definitions_json' => [
                ['field_code' => 'a', 'type' => 'text', 'label' => ['en' => 'A'], 'position' => 0],
                ['field_code' => 'b', 'type' => 'text', 'label' => ['en' => 'B'], 'position' => 1],
            ],
            'structure_json' => ['steps' => [
                'uuid-1' => ['label' => 'One', 'sections' => ['s-1' => ['label' => 'S1', 'columns' => 2, 'fields' => ['a']]]],
                'uuid-2' => ['label' => 'Two', 'sections' => ['s-2' => ['label' => 'S2', 'columns' => 2, 'fields' => ['b']]]],
            ]],
        ]);

        $components = FormFieldComponentBuilder::componentsFor($form);

        $this->assertCount(1, $components);
        $this->assertInstanceOf(Wizard::class, $components[0]);
    }

    public function test_preview_view_renders_with_uuid_keyed_steps(): void
    {
        $html = view('filament.forms.form-preview', [
            'fields' => [
                ['field_code' => 'a', 'type' => 'text', 'label' => ['en' => 'Alpha']],
            ],
            'structure' => ['steps' => [
                'uuid-1' => ['label' => 'First', 'sections' => ['s-1' => ['label' => 'S', 'columns' => 2, 'fields' => ['a']]]],
                'uuid-2' => ['label' => 'Second', 'sections' => []],
            ]],
        ])->render();

        $this->assertStringContainsString('Step 1', $html);
        $this->assertStringContainsString('Step 2', $html);
        // Wizard stepper shows each step's label.
        $this->assertStringContainsString('First', $html);
        $this->assertStringContainsString('Second', $html);
    }

    public function test_unplaced_fields_get_a_trailing_section(): void
    {
        $form = new Form([
            'field_definitions_json' => [
                ['field_code' => 'a', 'type' => 'text', 'label' => ['en' => 'A'], 'position' => 0],
                ['field_code' => 'orphan', 'type' => 'text', 'label' => ['en' => 'Orphan'], 'position' => 1],
            ],
            'structure_json' => ['steps' => [
                ['label' => 'Step 1', 'sections' => [['label' => 'Placed', 'columns' => 2, 'fields' => ['a']]]],
            ]],
        ]);

        $components = FormFieldComponentBuilder::componentsFor($form);

        // One placed section + one "Other details" section for the orphan field.
        $this->assertCount(2, $components);
        $this->assertContainsOnlyInstancesOf(Section::class, $components);
    }
}
