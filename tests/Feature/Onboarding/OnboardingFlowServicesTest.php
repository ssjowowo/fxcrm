<?php

namespace Tests\Feature\Onboarding;

use App\Models\Client;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\OnboardingFlow;
use App\Services\Onboarding\OnboardingFlowResolver;
use App\Services\Onboarding\OnboardingProgressEvaluator;
use App\States\FormSubmission\Submitted;
use Tests\TestCase;

class OnboardingFlowServicesTest extends TestCase
{
    public function test_resolver_picks_highest_priority_matching_flow(): void
    {
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey(), 'country_code' => 'GB']);

        OnboardingFlow::factory()->create([
            'brand_id' => $this->brand->getKey(), 'code' => 'catch_all', 'priority' => 0, 'entry_rules_json' => null,
        ]);
        OnboardingFlow::factory()->create([
            'brand_id' => $this->brand->getKey(), 'code' => 'gb_only', 'priority' => 10,
            'entry_rules_json' => ['attribute' => 'client.country_code', 'operator' => 'equals', 'value' => 'GB'],
        ]);

        $flow = app(OnboardingFlowResolver::class)->resolve($client);
        $this->assertSame('gb_only', $flow->code);
    }

    public function test_resolver_falls_back_to_catch_all_when_rule_fails(): void
    {
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey(), 'country_code' => 'JP']);

        OnboardingFlow::factory()->create([
            'brand_id' => $this->brand->getKey(), 'code' => 'catch_all', 'priority' => 0, 'entry_rules_json' => null,
        ]);
        OnboardingFlow::factory()->create([
            'brand_id' => $this->brand->getKey(), 'code' => 'gb_only', 'priority' => 10,
            'entry_rules_json' => ['attribute' => 'client.country_code', 'operator' => 'equals', 'value' => 'GB'],
        ]);

        $flow = app(OnboardingFlowResolver::class)->resolve($client);
        $this->assertSame('catch_all', $flow->code);
    }

    public function test_evaluator_advances_when_form_step_complete(): void
    {
        $this->actingAs($this->superAdmin);

        $form = Form::factory()->published()->create(['brand_id' => $this->brand->getKey(), 'code' => 'client_information']);
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);
        $flow = OnboardingFlow::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'code' => 'default',
            'steps_json' => [
                ['step_code' => 'info', 'step_type' => 'form_submission', 'step_config_json' => ['form_code' => 'client_information'], 'is_required' => true],
                ['step_code' => 'kyc', 'step_type' => 'kyc_verification', 'step_config_json' => [], 'is_required' => true],
            ],
        ]);

        // Submit the form so step 0 is complete.
        FormSubmission::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'form_id' => $form->getKey(),
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
            'status' => Submitted::class,
        ]);

        $evaluator = app(OnboardingProgressEvaluator::class);
        $progress = $evaluator->start($client, $flow);
        $this->assertSame(0, $progress->current_step_index);

        $evaluator->advance($progress);
        $this->assertSame(1, $progress->fresh()->current_step_index);
    }
}
