<?php

namespace Tests\Feature\RuleEngine;

use App\Domain\RuleEngine\RuleEvaluator;
use App\Domain\RuleEngine\Subjects\ClientRuleSubject;
use App\Domain\RuleEngine\Subjects\LeadRuleSubject;
use App\Models\Client;
use App\Models\Lead;
use Tests\TestCase;

class RuleEvaluatorTest extends TestCase
{
    public function test_simple_equals_rule_evaluates_against_client(): void
    {
        $client = Client::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'A',
            'last_name' => 'B',
            'email' => 'eval@test.test',
            'password' => bcrypt('x'),
            'locale' => 'en',
            'country_code' => 'GB',
        ]);

        $rule = ['attribute' => 'client.country_code', 'operator' => 'equals', 'value' => 'GB'];
        $this->assertTrue(app(RuleEvaluator::class)->evaluate($rule, new ClientRuleSubject($client)));

        $rule['value'] = 'US';
        $this->assertFalse(app(RuleEvaluator::class)->evaluate($rule, new ClientRuleSubject($client)));
    }

    public function test_and_composition(): void
    {
        $client = Client::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'A',
            'last_name' => 'B',
            'email' => 'and@test.test',
            'password' => bcrypt('x'),
            'locale' => 'en',
            'country_code' => 'GB',
            'is_us_tax_resident' => false,
        ]);

        $rule = ['and' => [
            ['attribute' => 'client.country_code', 'operator' => 'in', 'value' => ['GB', 'US']],
            ['attribute' => 'client.is_us_tax_resident', 'operator' => 'is_false'],
        ]];

        $this->assertTrue(app(RuleEvaluator::class)->evaluate($rule, new ClientRuleSubject($client)));
    }

    public function test_or_composition(): void
    {
        $lead = Lead::create([
            'brand_id' => $this->brand->getKey(),
            'email' => 'or@test.test',
            'country_code' => 'JP',
        ]);

        $rule = ['or' => [
            ['attribute' => 'lead.country_code', 'operator' => 'equals', 'value' => 'GB'],
            ['attribute' => 'lead.country_code', 'operator' => 'equals', 'value' => 'JP'],
        ]];

        $this->assertTrue(app(RuleEvaluator::class)->evaluate($rule, new LeadRuleSubject($lead)));
    }

    public function test_not_composition(): void
    {
        $client = Client::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'A',
            'last_name' => 'B',
            'email' => 'not@test.test',
            'password' => bcrypt('x'),
            'locale' => 'en',
            'country_code' => 'JP',
        ]);

        $rule = ['not' => ['attribute' => 'client.country_code', 'operator' => 'equals', 'value' => 'GB']];
        $this->assertTrue(app(RuleEvaluator::class)->evaluate($rule, new ClientRuleSubject($client)));
    }

    public function test_explain_returns_per_leaf_trace(): void
    {
        $client = Client::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'A',
            'last_name' => 'B',
            'email' => 'explain@test.test',
            'password' => bcrypt('x'),
            'locale' => 'en',
            'country_code' => 'GB',
        ]);

        $rule = ['and' => [
            ['attribute' => 'client.country_code', 'operator' => 'equals', 'value' => 'GB'],
            ['attribute' => 'client.country_code', 'operator' => 'equals', 'value' => 'US'],
        ]];

        $explanation = app(RuleEvaluator::class)->explain($rule, new ClientRuleSubject($client));

        $this->assertFalse($explanation['result']);
        $this->assertCount(2, $explanation['leaves']);
        $this->assertTrue($explanation['leaves'][0]['result']);
        $this->assertFalse($explanation['leaves'][1]['result']);
    }
}
