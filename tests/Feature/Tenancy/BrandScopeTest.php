<?php

namespace Tests\Feature\Tenancy;

use App\Models\Brand;
use App\Models\Jurisdiction;
use Filament\Facades\Filament;
use Tests\TestCase;

class BrandScopeTest extends TestCase
{
    public function test_records_are_scoped_to_current_tenant(): void
    {
        $otherBrand = Brand::create([
            'slug' => 'other',
            'name' => 'Other Brand',
            'default_locale' => 'en',
            'enabled_locales_json' => ['en'],
            'is_active' => true,
        ]);

        $otherJurisdiction = Jurisdiction::create([
            'brand_id' => $otherBrand->getKey(),
            'code' => 'XX',
            'display_name' => 'Other-only',
        ]);

        $regular = $this->makeUser('member@test', 'member');
        $this->actingAs($regular);

        Filament::setTenant($this->brand);

        $codes = Jurisdiction::query()->pluck('code')->all();

        $this->assertNotContains('XX', $codes, 'TeamA must not see TeamB jurisdictions');
        $this->assertContains('EU', $codes);
        $this->assertContains('UK', $codes);

        $this->assertNotNull($otherJurisdiction->fresh());
    }

    public function test_super_admin_bypasses_brand_scope(): void
    {
        Brand::create([
            'slug' => 'other',
            'name' => 'Other Brand',
            'default_locale' => 'en',
            'enabled_locales_json' => ['en'],
            'is_active' => true,
        ]);

        $this->actingAs($this->superAdmin);

        $count = Brand::query()->count();

        $this->assertSame(2, $count);
    }
}
