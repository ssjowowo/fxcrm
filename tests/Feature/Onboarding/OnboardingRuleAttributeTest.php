<?php

namespace Tests\Feature\Onboarding;

use App\Domain\RuleEngine\RuleEvaluator;
use App\Domain\RuleEngine\Subjects\ClientRuleSubject;
use App\Models\Client;
use App\Models\OnboardingFlow;
use App\Services\Onboarding\OnboardingProgressEvaluator;
use Tests\TestCase;

class OnboardingRuleAttributeTest extends TestCase
{
    public function test_in_onboarding_flow_attribute(): void
    {
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);
        $flow = OnboardingFlow::factory()->create(['brand_id' => $this->brand->getKey(), 'code' => 'default']);
        app(OnboardingProgressEvaluator::class)->start($client, $flow);

        $rule = ['attribute' => 'client.in_onboarding_flow.default', 'operator' => 'is_true'];
        $this->assertTrue(app(RuleEvaluator::class)->evaluate($rule, new ClientRuleSubject($client)));
    }

    public function test_has_completed_onboarding_attribute_is_field(): void
    {
        $client = Client::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'has_completed_onboarding' => true,
        ]);

        $rule = ['attribute' => 'client.has_completed_onboarding', 'operator' => 'is_true'];
        $this->assertTrue(app(RuleEvaluator::class)->evaluate($rule, new ClientRuleSubject($client)));
    }
}
