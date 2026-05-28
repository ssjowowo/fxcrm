<?php

namespace Tests\Feature\Kyc;

use App\Filament\Resources\KycConfigurations\Pages\CreateKycConfiguration;
use App\Models\KycConfiguration;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

class KycConfigurationFormTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);
    }

    public function test_create_page_renders_with_rule_builder_and_policy_select(): void
    {
        Livewire::test(CreateKycConfiguration::class)
            ->assertSuccessful()
            ->assertFormFieldExists('provider_code')
            ->assertFormFieldExists('mode')
            ->assertFormFieldExists('credentials_encrypted_json')
            ->assertFormFieldExists('settings_json')
            ->assertFormFieldExists('eligibility_rules_json')
            ->assertFormFieldExists('kyc_address_mismatch_policy');
    }

    public function test_settings_json_saves_as_array_and_rejects_invalid_json(): void
    {
        Livewire::test(CreateKycConfiguration::class)
            ->fillForm([
                'brand_id' => $this->brand->getKey(),
                'provider_code' => 'sumsub',
                'mode' => 'sandbox',
                'kyc_address_mismatch_policy' => 'flag_for_admin_review',
                'settings_json' => '{ not valid json',
            ])
            ->call('create')
            ->assertHasFormErrors(['settings_json']);

        Livewire::test(CreateKycConfiguration::class)
            ->fillForm([
                'brand_id' => $this->brand->getKey(),
                'provider_code' => 'sumsub',
                'mode' => 'sandbox',
                'kyc_address_mismatch_policy' => 'flag_for_admin_review',
                'settings_json' => '{"level_name": "basic-kyc-level"}',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $config = KycConfiguration::query()->latest('id')->first();
        $this->assertSame(['level_name' => 'basic-kyc-level'], $config->settings_json);
    }
}
