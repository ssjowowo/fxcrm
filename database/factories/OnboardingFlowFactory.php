<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\OnboardingFlow;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<OnboardingFlow>
 */
class OnboardingFlowFactory extends Factory
{
    protected $model = OnboardingFlow::class;

    public function definition(): array
    {
        $code = Str::snake($this->faker->unique()->words(2, true));

        return [
            'brand_id' => Brand::factory(),
            'code' => $code,
            'name' => ['en' => Str::headline($code)],
            'description' => ['en' => $this->faker->sentence()],
            'version' => 1,
            'steps_json' => [
                ['step_code' => 'info', 'step_type' => 'form_submission', 'step_config_json' => ['form_code' => 'client_information'], 'is_required' => true, 'entry_condition_json' => null],
            ],
            'entry_rules_json' => null,
            'priority' => 0,
            'is_active' => true,
        ];
    }
}
