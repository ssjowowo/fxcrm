<?php

namespace Tests\Feature\CustomFields;

use App\Models\Client;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use Tests\TestCase;

class CustomFieldValueStorageTest extends TestCase
{
    public function test_text_value_writes_to_value_text_column(): void
    {
        $field = $this->makeField('text', 'note');
        $client = $this->makeClient();

        $cfv = new CustomFieldValue([
            'custom_field_id' => $field->getKey(),
            'customizable_type' => Client::class,
            'customizable_id' => $client->getKey(),
        ]);
        $cfv->setRelation('customField', $field);
        $cfv->setTypedValue('Hello world');
        $cfv->save();

        $this->assertDatabaseHas('custom_field_values', [
            'id' => $cfv->getKey(),
            'value_text' => 'Hello world',
            'value_number' => null,
        ]);
    }

    public function test_number_value_writes_to_value_number_column(): void
    {
        $field = $this->makeField('number', 'amount');
        $client = $this->makeClient();

        $cfv = new CustomFieldValue([
            'custom_field_id' => $field->getKey(),
            'customizable_type' => Client::class,
            'customizable_id' => $client->getKey(),
        ]);
        $cfv->setRelation('customField', $field);
        $cfv->setTypedValue(42.5);
        $cfv->save();

        $this->assertSame(42.5, $cfv->refresh()->value_number);
        $this->assertNull($cfv->value_text);
    }

    public function test_multiselect_value_writes_to_value_json_column(): void
    {
        $field = $this->makeField('multiselect', 'flags');
        $client = $this->makeClient();

        $cfv = new CustomFieldValue([
            'custom_field_id' => $field->getKey(),
            'customizable_type' => Client::class,
            'customizable_id' => $client->getKey(),
        ]);
        $cfv->setRelation('customField', $field);
        $cfv->setTypedValue(['a', 'b', 'c']);
        $cfv->save();

        $this->assertSame(['a', 'b', 'c'], $cfv->refresh()->value_json);
    }

    public function test_setting_new_value_nulls_other_type_columns(): void
    {
        $field = $this->makeField('text', 'note');
        $client = $this->makeClient();

        $cfv = new CustomFieldValue([
            'custom_field_id' => $field->getKey(),
            'customizable_type' => Client::class,
            'customizable_id' => $client->getKey(),
        ]);
        $cfv->setRelation('customField', $field);
        $cfv->setTypedValue('first');
        $cfv->save();
        $this->assertSame('first', $cfv->value_text);

        $cfv->setTypedValue('second');
        $this->assertSame('second', $cfv->value_text);
        $this->assertNull($cfv->value_number);
    }

    private function makeField(string $type, string $code): CustomField
    {
        return CustomField::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Client::class,
            'code' => $code,
            'label_translatable_json' => ['en' => ucfirst($code)],
            'type' => $type,
        ]);
    }

    private function makeClient(): Client
    {
        return Client::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'A',
            'last_name' => 'B',
            'email' => 'cfv-'.uniqid().'@test.test',
            'password' => bcrypt('x'),
            'locale' => 'en',
        ]);
    }
}
