<?php

namespace Tests\Feature\Forms;

use App\Models\Client;
use App\Models\CustomField;
use App\Services\Forms\MappableFieldResolver;
use Filament\Facades\Filament;
use Tests\TestCase;

class FormMappingTypeCompatTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);
    }

    private function customField(string $code, string $type): void
    {
        CustomField::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Client::class,
            'code' => $code,
            'label_translatable_json' => ['en' => ucfirst($code)],
            'type' => $type,
            'is_active' => true,
            'position' => 0,
            'section' => 'custom_fields',
            'column_span' => 2,
        ]);
    }

    /** @param array<string, array<string, string>> $groups */
    private function flatKeys(array $groups): array
    {
        return collect($groups)->flatMap(fn ($group) => array_keys($group))->all();
    }

    public function test_string_field_offers_text_columns(): void
    {
        $keys = $this->flatKeys(MappableFieldResolver::optionsForClient('text'));

        $this->assertContains('col:first_name', $keys);
        $this->assertContains('col:last_name', $keys);
    }

    public function test_number_field_only_offers_number_targets(): void
    {
        $this->customField('age', 'number');
        $this->customField('nickname', 'text');

        $keys = $this->flatKeys(MappableFieldResolver::optionsForClient('number'));

        $this->assertContains('custom:age', $keys);
        $this->assertNotContains('custom:nickname', $keys);
        $this->assertNotContains('col:first_name', $keys);
    }

    public function test_date_field_only_offers_date_targets(): void
    {
        $this->customField('date_of_birth', 'date');
        $this->customField('age', 'number');

        $keys = $this->flatKeys(MappableFieldResolver::optionsForClient('date'));

        $this->assertContains('custom:date_of_birth', $keys);
        $this->assertNotContains('custom:age', $keys);
        $this->assertNotContains('col:first_name', $keys);
    }

    public function test_address_field_only_offers_the_address_target(): void
    {
        $this->assertSame(
            ['Address' => ['address' => 'Full address']],
            MappableFieldResolver::optionsForClient('address'),
        );
    }

    public function test_file_field_offers_nothing(): void
    {
        $this->assertSame([], MappableFieldResolver::optionsForClient('file'));
    }
}
