<?php

namespace Tests\Feature\RuleEngine;

use App\Domain\RuleEngine\AttributeResolver;
use App\Domain\RuleEngine\Subjects\ClientRuleSubject;
use App\Models\Client;
use Tests\TestCase;

class AttributeResolverTest extends TestCase
{
    public function test_resolver_caches_within_same_request(): void
    {
        $client = Client::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'A',
            'last_name' => 'B',
            'email' => 'cache@test.test',
            'password' => bcrypt('x'),
            'locale' => 'en',
            'country_code' => 'GB',
        ]);

        $resolver = app(AttributeResolver::class);
        $subject = new ClientRuleSubject($client);

        $first = $resolver->resolve('client.country_code', $subject);
        $client->update(['country_code' => 'US']);
        $second = $resolver->resolve('client.country_code', $subject);

        $this->assertSame('GB', $first);
        $this->assertSame('GB', $second, 'Resolver must cache within a request');

        $resolver->clear();
        $third = $resolver->resolve('client.country_code', $client->fresh() ? new ClientRuleSubject($client->fresh()) : $subject);
        $this->assertSame('US', $third);
    }

    public function test_unknown_attribute_throws_in_strict_mode(): void
    {
        config(['rule-engine.strict_attribute_resolution' => true]);

        $client = Client::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'A',
            'last_name' => 'B',
            'email' => 'strict@test.test',
            'password' => bcrypt('x'),
            'locale' => 'en',
        ]);

        $this->expectException(\RuntimeException::class);
        app(AttributeResolver::class)->resolve('nonexistent.attribute', new ClientRuleSubject($client));
    }

    public function test_unknown_attribute_returns_null_in_lenient_mode(): void
    {
        config(['rule-engine.strict_attribute_resolution' => false]);

        $client = Client::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'A',
            'last_name' => 'B',
            'email' => 'lenient@test.test',
            'password' => bcrypt('x'),
            'locale' => 'en',
        ]);

        $this->assertNull(app(AttributeResolver::class)->resolve('nonexistent.attribute', new ClientRuleSubject($client)));
    }
}
