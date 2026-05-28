<?php

namespace Tests\Feature\Filament;

use App\Models\Client;
use App\Models\CustomField;
use App\Models\ModelLayout;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

class LayoutBuilderTest extends TestCase
{
    protected function actAsAdminWithTenant(): void
    {
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);
    }

    public function test_loads_empty_layout_when_none_exists(): void
    {
        $this->actAsAdminWithTenant();

        $component = Livewire::test('layout-builder', [
            'modelType' => Client::class,
            'context' => 'form',
        ]);

        $this->assertSame([], $component->get('sections'));
    }

    public function test_loads_existing_layout_from_database(): void
    {
        $this->actAsAdminWithTenant();

        ModelLayout::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Client::class,
            'context' => 'form',
            'role' => null,
            'schema_json' => [
                'sections' => [
                    [
                        'code' => 'identity',
                        'label_translatable_json' => ['en' => 'Identity'],
                        'columns' => 2,
                        'fields' => ['first_name', 'last_name'],
                    ],
                ],
            ],
            'is_default' => false,
        ]);

        $component = Livewire::test('layout-builder', [
            'modelType' => Client::class,
            'context' => 'form',
        ]);

        $sections = $component->get('sections');
        $this->assertCount(1, $sections);
        $this->assertSame('identity', $sections[0]['code']);
        $this->assertEquals(['first_name', 'last_name'], $sections[0]['fields']);
    }

    public function test_add_section_appends_new_default_section(): void
    {
        $this->actAsAdminWithTenant();

        $component = Livewire::test('layout-builder', [
            'modelType' => Client::class,
            'context' => 'form',
        ])->call('addSection');

        $sections = $component->get('sections');
        $this->assertCount(1, $sections);
        $this->assertSame('section_1', $sections[0]['code']);
        $this->assertSame(2, $sections[0]['columns']);
        $this->assertSame([], $sections[0]['fields']);
        $this->assertTrue($component->get('dirty'));
    }

    public function test_remove_section_drops_it_and_reindexes(): void
    {
        $this->actAsAdminWithTenant();

        $component = Livewire::test('layout-builder', [
            'modelType' => Client::class,
            'context' => 'form',
        ])
            ->call('addSection')
            ->call('addSection')
            ->call('removeSection', 0);

        $this->assertCount(1, $component->get('sections'));
    }

    public function test_update_section_metadata(): void
    {
        $this->actAsAdminWithTenant();

        $component = Livewire::test('layout-builder', [
            'modelType' => Client::class,
            'context' => 'form',
        ])
            ->call('addSection')
            ->call('updateSectionLabel', 0, 'Personal Info', 'en')
            ->call('updateSectionCode', 0, 'personal')
            ->call('updateSectionColumns', 0, 3);

        $sections = $component->get('sections');
        $this->assertSame('Personal Info', $sections[0]['label_translatable_json']['en']);
        $this->assertSame('personal', $sections[0]['code']);
        $this->assertSame(3, $sections[0]['columns']);
    }

    public function test_column_count_clamped_to_one_to_four(): void
    {
        $this->actAsAdminWithTenant();

        $component = Livewire::test('layout-builder', [
            'modelType' => Client::class,
            'context' => 'form',
        ])
            ->call('addSection')
            ->call('updateSectionColumns', 0, 99);

        $this->assertSame(4, $component->get('sections')[0]['columns']);

        $component->call('updateSectionColumns', 0, -5);
        $this->assertSame(1, $component->get('sections')[0]['columns']);
    }

    public function test_move_field_from_palette_to_section(): void
    {
        $this->actAsAdminWithTenant();

        CustomField::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Client::class,
            'code' => 'risk_score',
            'label_translatable_json' => ['en' => 'Risk Score'],
            'type' => 'number',
            'position' => 0,
            'section' => 'custom_fields',
            'is_active' => true,
        ]);

        $component = Livewire::test('layout-builder', [
            'modelType' => Client::class,
            'context' => 'form',
        ])
            ->call('addSection')
            ->call('moveField', 'risk_score', -1, 0, 0, true);

        $sections = $component->get('sections');
        $this->assertEquals(['risk_score'], $sections[0]['fields']);
    }

    public function test_reorder_sections(): void
    {
        $this->actAsAdminWithTenant();

        $component = Livewire::test('layout-builder', [
            'modelType' => Client::class,
            'context' => 'form',
        ])
            ->call('addSection')
            ->call('addSection')
            ->call('addSection')
            ->call('updateSectionCode', 0, 'first')
            ->call('updateSectionCode', 1, 'second')
            ->call('updateSectionCode', 2, 'third')
            ->call('reorderSections', ['2', '0', '1']);

        $codes = collect($component->get('sections'))->pluck('code')->all();
        $this->assertEquals(['third', 'first', 'second'], $codes);
    }

    public function test_remove_field_drops_it_from_section(): void
    {
        $this->actAsAdminWithTenant();

        CustomField::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Client::class,
            'code' => 'priority',
            'label_translatable_json' => ['en' => 'Priority'],
            'type' => 'text',
            'position' => 0,
            'section' => 'custom_fields',
            'is_active' => true,
        ]);

        $component = Livewire::test('layout-builder', [
            'modelType' => Client::class,
            'context' => 'form',
        ])
            ->call('addSection')
            ->call('moveField', 'priority', -1, 0, 0, true)
            ->call('removeField', 0, 0);

        $this->assertSame([], $component->get('sections')[0]['fields']);
    }

    public function test_save_persists_layout_to_database(): void
    {
        $this->actAsAdminWithTenant();

        Livewire::test('layout-builder', [
            'modelType' => Client::class,
            'context' => 'form',
        ])
            ->call('addSection')
            ->call('updateSectionLabel', 0, 'Identity', 'en')
            ->call('save');

        $this->assertDatabaseHas('model_layouts', [
            'brand_id' => $this->brand->getKey(),
            'model_type' => Client::class,
            'context' => 'form',
            'role' => null,
            'is_default' => false,
        ]);

        $layout = ModelLayout::query()
            ->where('brand_id', $this->brand->getKey())
            ->where('model_type', Client::class)
            ->first();

        $this->assertSame('Identity', $layout->schema_json['sections'][0]['label_translatable_json']['en']);
    }

    public function test_available_fields_excludes_assigned_fields(): void
    {
        $this->actAsAdminWithTenant();

        CustomField::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Client::class,
            'code' => 'used_field',
            'label_translatable_json' => ['en' => 'Used'],
            'type' => 'text',
            'position' => 0,
            'section' => 'custom_fields',
            'is_active' => true,
        ]);
        CustomField::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Client::class,
            'code' => 'free_field',
            'label_translatable_json' => ['en' => 'Free'],
            'type' => 'text',
            'position' => 1,
            'section' => 'custom_fields',
            'is_active' => true,
        ]);

        $component = Livewire::test('layout-builder', [
            'modelType' => Client::class,
            'context' => 'form',
        ])
            ->call('addSection')
            ->call('moveField', 'used_field', -1, 0, 0, true);

        $available = $component->instance()->availableFields();
        $codes = $available->pluck('code')->all();

        $this->assertContains('free_field', $codes);
        $this->assertNotContains('used_field', $codes);
    }
}
