<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\CountryMapping;
use App\Models\CountryJurisdiction;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use League\ISO3166\ISO3166;

class UnmappedCountries extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return auth()->user()?->can('country_mapping.manage') ?? false;
    }

    protected function getStats(): array
    {
        $tenant = Filament::getTenant();

        if (! $tenant) {
            return [];
        }

        $total = count((new ISO3166)->all());
        $mapped = CountryJurisdiction::query()
            ->where('brand_id', $tenant->getKey())
            ->whereNotNull('jurisdiction_id')
            ->count();
        $unmapped = $total - $mapped;

        return [
            Stat::make('Unmapped countries', $unmapped)
                ->description($unmapped === 0 ? 'All countries mapped' : 'Map countries →')
                ->descriptionIcon($unmapped === 0 ? 'heroicon-o-check-circle' : 'heroicon-o-arrow-right')
                ->color($unmapped === 0 ? 'success' : 'danger')
                ->url($unmapped > 0
                    ? CountryMapping::getUrl(['tableFilters' => ['jurisdiction_id' => ['value' => '__unmapped__']]])
                    : null),
        ];
    }
}
