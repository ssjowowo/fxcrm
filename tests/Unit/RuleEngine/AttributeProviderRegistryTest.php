<?php

namespace Tests\Unit\RuleEngine;

use App\RuleEngine\AttributeProviders\AttributeProviderRegistry;
use App\RuleEngine\AttributeProviders\ClientJurisdictionAttributeProvider;
use App\RuleEngine\AttributeProviders\LeadJurisdictionAttributeProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class AttributeProviderRegistryTest extends TestCase
{
    public function test_register_and_get_round_trip(): void
    {
        $registry = new AttributeProviderRegistry;
        $provider = new ClientJurisdictionAttributeProvider;

        $registry->register($provider);

        $this->assertSame($provider, $registry->get('client.jurisdiction.code'));
    }

    public function test_unknown_key_throws(): void
    {
        $registry = new AttributeProviderRegistry;

        $this->expectException(RuntimeException::class);
        $registry->get('nonexistent.key');
    }

    public function test_jurisdiction_providers_return_null_for_invalid_subject(): void
    {
        $client = new ClientJurisdictionAttributeProvider;
        $lead = new LeadJurisdictionAttributeProvider;

        $this->assertNull($client->resolve(null));
        $this->assertNull($lead->resolve(null));
    }

    public function test_provider_metadata_reports_correct_subject_types(): void
    {
        $this->assertSame(['App\\Models\\Client'], (new ClientJurisdictionAttributeProvider)->subjectTypes());
        $this->assertSame(['App\\Models\\Lead'], (new LeadJurisdictionAttributeProvider)->subjectTypes());
        $this->assertSame('string', (new ClientJurisdictionAttributeProvider)->valueType());
    }

    public function test_keys_list_what_is_registered(): void
    {
        $registry = new AttributeProviderRegistry;
        $registry->register(new ClientJurisdictionAttributeProvider);
        $registry->register(new LeadJurisdictionAttributeProvider);

        $this->assertSame(
            ['client.jurisdiction.code', 'lead.jurisdiction.code'],
            $registry->keys(),
        );
    }
}
