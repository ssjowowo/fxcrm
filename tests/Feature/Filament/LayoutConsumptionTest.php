<?php

namespace Tests\Feature\Filament;

use App\Filament\CustomFields\CustomFieldFormBuilder;
use App\Filament\CustomFields\CustomFieldInfolistBuilder;
use App\Models\CustomField;
use App\Models\Lead;
use App\Models\ModelLayout;
use App\Services\Layouts\LayoutResolver;
use Filament\Facades\Filament;
use Tests\TestCase;

class LayoutConsumptionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);
    }

    public function test_resolver_returns_brand_layout_when_present(): void
    {
        ModelLayout::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Lead::class,
            'context' => 'form',
            'role' => null,
            'schema_json' => ['sections' => [['code' => 'brand', 'label_translatable_json' => ['en' => 'Brand'], 'columns' => 3, 'fields' => []]]],
            'is_default' => false,
        ]);

        $schema = app(LayoutResolver::class)->resolve(Lead::class, 'form', $this->brand);

        $this->assertNotNull($schema);
        $this->assertSame('brand', $schema['sections'][0]['code']);
        $this->assertSame(3, $schema['sections'][0]['columns']);
    }

    public function test_resolver_falls_back_to_global_default(): void
    {
        ModelLayout::create([
            'brand_id' => null,
            'model_type' => Lead::class,
            'context' => 'form',
            'role' => null,
            'schema_json' => ['sections' => [['code' => 'global', 'label_translatable_json' => ['en' => 'Global'], 'columns' => 1, 'fields' => []]]],
            'is_default' => true,
        ]);

        $schema = app(LayoutResolver::class)->resolve(Lead::class, 'form', $this->brand);

        $this->assertSame('global', $schema['sections'][0]['code']);
    }

    public function test_resolver_returns_null_when_no_layout_exists(): void
    {
        $schema = app(LayoutResolver::class)->resolve(Lead::class, 'form', $this->brand);

        $this->assertNull($schema);
    }

    public function test_form_builder_produces_sections_with_configured_columns(): void
    {
        CustomField::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Lead::class,
            'code' => 'risk_score',
            'label_translatable_json' => ['en' => 'Risk Score'],
            'type' => 'number',
            'position' => 0,
            'section' => 'custom_fields',
            'column_span' => 2,
            'is_active' => true,
        ]);

        ModelLayout::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Lead::class,
            'context' => 'form',
            'role' => null,
            'schema_json' => [
                'sections' => [
                    [
                        'code' => 'risk',
                        'label_translatable_json' => ['en' => 'Risk Profile'],
                        'columns' => 4,
                        'fields' => ['risk_score'],
                    ],
                ],
            ],
            'is_default' => false,
        ]);

        $sections = CustomFieldFormBuilder::sectionsFromLayout(Lead::class, $this->brand);

        $this->assertCount(1, $sections);
        $this->assertSame(4, $sections[0]->getColumns()['lg']);
        $this->assertSame('Risk Profile', $sections[0]->getHeading());
    }

    public function test_form_builder_hides_fields_not_placed_in_layout(): void
    {
        CustomField::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Lead::class,
            'code' => 'placed_field',
            'label_translatable_json' => ['en' => 'Placed'],
            'type' => 'text',
            'position' => 0,
            'section' => 'custom_fields',
            'is_active' => true,
        ]);
        CustomField::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Lead::class,
            'code' => 'unplaced_field',
            'label_translatable_json' => ['en' => 'Unplaced'],
            'type' => 'text',
            'position' => 1,
            'section' => 'custom_fields',
            'is_active' => true,
        ]);

        ModelLayout::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Lead::class,
            'context' => 'form',
            'role' => null,
            'schema_json' => [
                'sections' => [
                    [
                        'code' => 'visible',
                        'label_translatable_json' => ['en' => 'Visible'],
                        'columns' => 2,
                        'fields' => ['placed_field'],
                    ],
                ],
            ],
            'is_default' => false,
        ]);

        $placed = CustomFieldFormBuilder::placedFieldCodes(Lead::class, $this->brand);

        $this->assertContains('placed_field', $placed);
        $this->assertNotContains('unplaced_field', $placed);
    }

    public function test_infolist_builder_produces_sections_from_layout(): void
    {
        CustomField::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Lead::class,
            'code' => 'notes_field',
            'label_translatable_json' => ['en' => 'Notes'],
            'type' => 'textarea',
            'position' => 0,
            'section' => 'custom_fields',
            'is_active' => true,
        ]);

        ModelLayout::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Lead::class,
            'context' => 'infolist',
            'role' => null,
            'schema_json' => [
                'sections' => [
                    [
                        'code' => 'notes',
                        'label_translatable_json' => ['en' => 'Notes Section'],
                        'columns' => 1,
                        'fields' => ['notes_field'],
                    ],
                ],
            ],
            'is_default' => false,
        ]);

        $sections = CustomFieldInfolistBuilder::sectionsFromLayout(Lead::class, $this->brand);

        $this->assertCount(1, $sections);
        $this->assertSame(1, $sections[0]->getColumns()['lg']);
        $this->assertSame('Notes Section', $sections[0]->getHeading());
    }

    public function test_returns_empty_array_when_no_layout(): void
    {
        $sections = CustomFieldFormBuilder::sectionsFromLayout(Lead::class, $this->brand);
        $this->assertSame([], $sections);

        $sections = CustomFieldInfolistBuilder::sectionsFromLayout(Lead::class, $this->brand);
        $this->assertSame([], $sections);
    }
}
