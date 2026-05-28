<?php

namespace Tests\Feature\CustomFields;

use App\Models\Client;
use App\Models\CustomField;
use App\Models\Lead;
use Tests\TestCase;

class HasCustomFieldsTraitTest extends TestCase
{
    public function test_set_and_get_custom_field_round_trip(): void
    {
        $field = CustomField::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Client::class,
            'code' => 'trading_experience',
            'label_translatable_json' => ['en' => 'Trading experience'],
            'type' => 'select',
            'config_json' => ['options' => [
                ['value' => 'beginner', 'label' => 'Beginner'],
                ['value' => 'advanced', 'label' => 'Advanced'],
            ]],
        ]);

        $client = Client::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'A',
            'last_name' => 'B',
            'email' => 'hcf@test.test',
            'password' => bcrypt('x'),
            'locale' => 'en',
        ]);

        $client->setCustomField('trading_experience', 'advanced');

        $this->assertSame('advanced', $client->customField('trading_experience'));
        $this->assertSame(['trading_experience' => 'advanced'], $client->getAllCustomFields());
        $this->assertSame(1, $field->fresh()->values()->count());
    }

    public function test_unknown_code_throws(): void
    {
        $client = Client::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'A',
            'last_name' => 'B',
            'email' => 'unknown@test.test',
            'password' => bcrypt('x'),
            'locale' => 'en',
        ]);

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $client->setCustomField('does_not_exist', 'value');
    }

    public function test_custom_field_resolves_via_rule_engine_attribute(): void
    {
        $field = CustomField::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Client::class,
            'code' => 'risk_tolerance',
            'label_translatable_json' => ['en' => 'Risk tolerance'],
            'type' => 'text',
        ]);

        $client = Client::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'A',
            'last_name' => 'B',
            'email' => 'risk@test.test',
            'password' => bcrypt('x'),
            'locale' => 'en',
        ]);
        $client->setCustomField('risk_tolerance', 'high');

        $subject = new \App\Domain\RuleEngine\Subjects\ClientRuleSubject($client);
        $value = app(\App\Domain\RuleEngine\AttributeResolver::class)->resolve('client.custom.risk_tolerance', $subject);

        $this->assertSame('high', $value);
    }
}
