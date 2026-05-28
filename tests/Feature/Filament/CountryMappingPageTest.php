<?php

namespace Tests\Feature\Filament;

use App\Filament\Pages\CountryMapping;
use App\Models\CountryJurisdiction;
use Tests\TestCase;

class CountryMappingPageTest extends TestCase
{
    public function test_super_admin_can_access_page(): void
    {
        $this->actingAs($this->superAdmin);

        $this->assertTrue(CountryMapping::canAccess());
    }

    public function test_member_cannot_access_page(): void
    {
        $member = $this->makeUser('member@test', 'member');
        $this->actingAs($member);

        $this->assertFalse(CountryMapping::canAccess());
    }

    public function test_iso_country_list_has_expected_count(): void
    {
        $countries = CountryMapping::isoCountries();
        $this->assertGreaterThanOrEqual(240, count($countries));
        $this->assertLessThanOrEqual(260, count($countries));
    }

    public function test_country_jurisdiction_rows_seeded_for_default_brand(): void
    {
        $count = CountryJurisdiction::query()
            ->where('brand_id', $this->brand->getKey())
            ->count();

        $this->assertGreaterThanOrEqual(240, $count);
    }

    public function test_flag_helper_produces_two_chars_for_alpha2(): void
    {
        $this->assertSame(2, mb_strlen(CountryMapping::flag('GR')));
    }
}
