<?php

namespace Tests\Feature\RuleEngine;

use App\Models\Client;
use App\Models\Lead;
use App\RuleEngine\AttributeProviders\AttributeProviderRegistry;
use App\RuleEngine\AttributeProviders\Common\ModelFieldProviderFactory;
use Tests\TestCase;

class ModelFieldProviderFactoryTest extends TestCase
{
    public function test_discovers_lead_columns_as_field_providers(): void
    {
        $providers = ModelFieldProviderFactory::providersFor(Lead::class, 'lead');

        $keys = collect($providers)->map(fn ($p) => $p->key())->all();

        $this->assertContains('lead.first_name', $keys);
        $this->assertContains('lead.last_name', $keys);
        $this->assertContains('lead.email', $keys);
        $this->assertContains('lead.phone', $keys);
        $this->assertContains('lead.status', $keys);
        $this->assertContains('lead.country_code', $keys);
        $this->assertContains('lead.city', $keys);
    }

    public function test_discovers_client_columns_as_field_providers(): void
    {
        $providers = ModelFieldProviderFactory::providersFor(Client::class, 'client');

        $keys = collect($providers)->map(fn ($p) => $p->key())->all();

        $this->assertContains('client.first_name', $keys);
        $this->assertContains('client.email', $keys);
        $this->assertContains('client.locale', $keys);
        $this->assertContains('client.country_code', $keys);
    }

    public function test_excludes_sensitive_columns(): void
    {
        $providers = ModelFieldProviderFactory::providersFor(Client::class, 'client');

        $keys = collect($providers)->map(fn ($p) => $p->key())->all();

        $this->assertNotContains('client.password', $keys);
        $this->assertNotContains('client.remember_token', $keys);
        $this->assertNotContains('client.id', $keys);
        $this->assertNotContains('client.deleted_at', $keys);
    }

    public function test_excludes_json_columns(): void
    {
        $providers = ModelFieldProviderFactory::providersFor(Lead::class, 'lead');

        $keys = collect($providers)->map(fn ($p) => $p->key())->all();

        $this->assertNotContains('lead.address_normalized_json', $keys);
        $this->assertNotContains('lead.tax_residence_country_codes_json', $keys);
    }

    public function test_each_provider_carries_field_category(): void
    {
        $providers = ModelFieldProviderFactory::providersFor(Lead::class, 'lead');

        foreach ($providers as $p) {
            $this->assertSame('field', $p->category());
            $this->assertSame([Lead::class], $p->subjectTypes());
        }
    }

    public function test_registered_in_global_registry(): void
    {
        $registry = app(AttributeProviderRegistry::class);

        $this->assertTrue($registry->has('lead.first_name'));
        $this->assertTrue($registry->has('lead.email'));
        $this->assertTrue($registry->has('client.first_name'));
        $this->assertTrue($registry->has('client.locale'));
    }

    public function test_boolean_columns_detected_via_cast(): void
    {
        $providers = collect(ModelFieldProviderFactory::providersFor(Client::class, 'client'))
            ->keyBy(fn ($p) => $p->key());

        $this->assertSame('boolean', $providers['client.two_factor_enabled']->valueType());
        $this->assertSame('boolean', $providers['client.is_us_tax_resident']->valueType());
        $this->assertSame('boolean', $providers['client.has_open_trades_cached']->valueType());
    }

    public function test_datetime_cast_columns_detected_as_date(): void
    {
        $providers = collect(ModelFieldProviderFactory::providersFor(Client::class, 'client'))
            ->keyBy(fn ($p) => $p->key());

        $this->assertSame('date', $providers['client.last_login_at']->valueType());
        $this->assertSame('date', $providers['client.address_verified_at']->valueType());
    }

    public function test_float_cast_columns_detected_as_number(): void
    {
        $providers = collect(ModelFieldProviderFactory::providersFor(Client::class, 'client'))
            ->keyBy(fn ($p) => $p->key());

        $this->assertSame('number', $providers['client.address_geolocation_lat']->valueType());
    }

    public function test_resolves_field_value_from_subject(): void
    {
        $lead = Lead::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'Field',
            'last_name' => 'Provider',
            'email' => 'fp@test.test',
        ]);

        $providers = collect(ModelFieldProviderFactory::providersFor(Lead::class, 'lead'))
            ->keyBy(fn ($p) => $p->key());

        $this->assertSame('Field', $providers['lead.first_name']->resolve($lead));
        $this->assertSame('fp@test.test', $providers['lead.email']->resolve($lead));
    }
}
