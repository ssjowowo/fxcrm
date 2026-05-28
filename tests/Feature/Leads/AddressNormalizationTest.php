<?php

namespace Tests\Feature\Leads;

use App\Domain\Addresses\NoneAddressValidationProvider;
use App\Models\Lead;
use App\Support\CountryAddressFormatService;
use Tests\TestCase;

class AddressNormalizationTest extends TestCase
{
    public function test_none_provider_returns_input_unchanged(): void
    {
        $provider = new NoneAddressValidationProvider;
        $result = $provider->validate(['address_line_1' => '1 Main St', 'city' => 'Reading', 'country_code' => 'GB']);

        $this->assertTrue($result->isValid);
        $this->assertSame('1 Main St', $result->normalized['address_line_1']);
    }

    public function test_country_format_service_orders_us_zip_after_state(): void
    {
        $us = CountryAddressFormatService::formatFor('US');
        $codes = collect($us['fields'])->pluck('code')->all();

        $this->assertEquals(
            ['address_line_1', 'address_line_2', 'city', 'state_or_region_code', 'postal_code'],
            $codes,
        );
    }

    public function test_country_format_service_falls_back_for_unknown_country(): void
    {
        $profile = CountryAddressFormatService::formatFor('ZW');
        $this->assertCount(5, $profile['fields']);
    }

    public function test_address_change_resets_verification_status(): void
    {
        $lead = Lead::create([
            'brand_id' => $this->brand->getKey(),
            'email' => 'addr@test.test',
            'country_code' => 'GB',
            'address_line_1' => '1 Old Street',
            'city' => 'Reading',
            'postal_code' => 'RG1 1AA',
            'address_verification_status' => 'verified_by_kyc_provider',
            'address_verified_at' => now(),
        ]);

        $lead->update(['address_line_1' => '2 New Street']);

        $this->assertSame('unverified', $lead->fresh()->address_verification_status);
        $this->assertNull($lead->fresh()->address_verified_at);
    }
}
