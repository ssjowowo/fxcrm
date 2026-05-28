<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\BrandOnboardingSetting;
use App\Models\OnboardingFlow;
use Illuminate\Database\Seeder;

class OnboardingFlowsSeeder extends Seeder
{
    public function run(): void
    {
        Brand::query()->each(fn (Brand $brand) => $this->seedForBrand($brand));
    }

    public function seedForBrand(Brand $brand): void
    {
        OnboardingFlow::withoutGlobalScopes()->updateOrCreate(
            ['brand_id' => $brand->getKey(), 'code' => 'default'],
            [
                'name' => ['en' => 'Default Onboarding'],
                'description' => ['en' => 'The standard new-client onboarding journey.'],
                'version' => 1,
                'priority' => 0,
                'is_active' => true,
                'entry_rules_json' => null,
                'steps_json' => [
                    ['step_code' => 'client_info', 'step_type' => 'form_submission', 'step_config_json' => ['form_code' => 'client_information'], 'is_required' => true, 'entry_condition_json' => null],
                    ['step_code' => 'documents', 'step_type' => 'document_upload', 'step_config_json' => ['required_purposes' => ['identity_proof']], 'is_required' => true, 'entry_condition_json' => null],
                    ['step_code' => 'kyc', 'step_type' => 'kyc_verification', 'step_config_json' => [], 'is_required' => true, 'entry_condition_json' => null],
                ],
            ],
        );

        BrandOnboardingSetting::updateOrCreate(
            ['brand_id' => $brand->getKey()],
            ['portal_gate_mode' => 'hard_redirect', 'abandon_after_days' => 30],
        );
    }
}
