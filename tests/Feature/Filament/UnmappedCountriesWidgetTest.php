<?php

namespace Tests\Feature\Filament;

use App\Filament\Widgets\UnmappedCountries;
use App\Models\CountryJurisdiction;
use App\Models\Jurisdiction;
use Tests\TestCase;

class UnmappedCountriesWidgetTest extends TestCase
{
    public function test_widget_shows_full_count_when_nothing_mapped(): void
    {
        $this->actingAs($this->superAdmin);
        $this->withTenant();

        $widget = new UnmappedCountries;
        $reflection = new \ReflectionMethod($widget, 'getStats');
        $reflection->setAccessible(true);
        $stats = $reflection->invoke($widget);

        $this->assertNotEmpty($stats);
        $this->assertSame('Unmapped countries', $stats[0]->getLabel());
        $this->assertGreaterThan(0, (int) $stats[0]->getValue());
    }

    public function test_widget_success_state_when_all_mapped(): void
    {
        $this->actingAs($this->superAdmin);
        $this->withTenant();

        $jurisdiction = Jurisdiction::query()
            ->where('brand_id', $this->brand->getKey())
            ->where('code', 'EU')
            ->firstOrFail();

        CountryJurisdiction::query()
            ->where('brand_id', $this->brand->getKey())
            ->update(['jurisdiction_id' => $jurisdiction->getKey()]);

        $widget = new UnmappedCountries;
        $reflection = new \ReflectionMethod($widget, 'getStats');
        $reflection->setAccessible(true);
        $stats = $reflection->invoke($widget);

        $this->assertSame(0, (int) $stats[0]->getValue());
    }

    public function test_widget_hidden_without_permission(): void
    {
        $member = $this->makeUser('member@test', 'member');
        $this->actingAs($member);

        $this->assertFalse(UnmappedCountries::canView());
    }
}
