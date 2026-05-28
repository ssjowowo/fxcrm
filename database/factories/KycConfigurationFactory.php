<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\KycConfiguration;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<KycConfiguration> */
class KycConfigurationFactory extends Factory
{
    protected $model = KycConfiguration::class;

    public function definition(): array
    {
        return [
            'brand_id' => Brand::factory(),
            'provider_code' => 'sumsub',
            'mode' => 'sandbox',
            'display_name' => 'Sumsub (sandbox)',
            'credentials_encrypted_json' => ['app_token' => 'sbx:test', 'secret_key' => 'secret'],
            'settings_json' => [],
            'eligibility_rules_json' => null,
            'auto_pull_documents' => true,
            'auto_apply_verdicts' => false,
            'kyc_address_mismatch_policy' => 'flag_for_admin_review',
            'is_active' => true,
        ];
    }
}
