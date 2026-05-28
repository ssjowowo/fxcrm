<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Client;
use App\Models\ClientOnboardingProgress;
use App\Models\OnboardingFlow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClientOnboardingProgress>
 */
class ClientOnboardingProgressFactory extends Factory
{
    protected $model = ClientOnboardingProgress::class;

    public function definition(): array
    {
        return [
            'brand_id' => Brand::factory(),
            'client_id' => Client::factory(),
            'flow_id' => OnboardingFlow::factory(),
            'flow_version_at_entry' => 1,
            'current_step_index' => 0,
            'completed_steps_json' => [],
            'status' => 'in_progress',
            'entered_at' => now(),
            'last_activity_at' => now(),
        ];
    }
}
