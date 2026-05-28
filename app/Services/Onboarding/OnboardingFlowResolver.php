<?php

namespace App\Services\Onboarding;

use App\Domain\RuleEngine\RuleEvaluator;
use App\Domain\RuleEngine\Subjects\ClientRuleSubject;
use App\Models\Client;
use App\Models\OnboardingFlow;

class OnboardingFlowResolver
{
    public function __construct(
        private readonly RuleEvaluator $ruleEvaluator,
    ) {
    }

    /**
     * Return the highest-priority active flow whose entry rules match the
     * client. A flow with no entry rules matches everyone (catch-all).
     */
    public function resolve(Client $client): ?OnboardingFlow
    {
        $flows = OnboardingFlow::query()
            ->where('brand_id', $client->brand_id)
            ->where('is_active', true)
            ->orderByDesc('priority')
            ->orderBy('id')
            ->get();

        $subject = new ClientRuleSubject($client);

        foreach ($flows as $flow) {
            $rules = $flow->entry_rules_json;

            if (empty($rules) || $this->ruleEvaluator->evaluate($rules, $subject)) {
                return $flow;
            }
        }

        return null;
    }
}
