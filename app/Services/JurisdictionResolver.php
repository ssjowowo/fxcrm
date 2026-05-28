<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\CountryJurisdiction;
use App\Models\Jurisdiction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cache;

class JurisdictionResolver
{
    public function resolve(string $countryCode, ?Brand $brand = null): ?Jurisdiction
    {
        $brand = $brand ?? $this->currentBrand();

        if (! $brand) {
            return null;
        }

        $cacheKey = "jurisdiction:{$brand->getKey()}:".strtoupper($countryCode);

        return Cache::remember($cacheKey, now()->addMinutes(60), function () use ($brand, $countryCode) {
            $mapping = CountryJurisdiction::query()
                ->where('brand_id', $brand->getKey())
                ->where('country_code', strtoupper($countryCode))
                ->with('jurisdiction')
                ->first();

            return $mapping?->jurisdiction;
        });
    }

    public function isBlocked(string $countryCode, ?Brand $brand = null): bool
    {
        $brand = $brand ?? $this->currentBrand();

        if (! $brand) {
            return false;
        }

        return CountryJurisdiction::query()
            ->where('brand_id', $brand->getKey())
            ->where('country_code', strtoupper($countryCode))
            ->where('is_blocked_for_registration', true)
            ->exists();
    }

    private function currentBrand(): ?Brand
    {
        $tenant = Filament::getTenant();

        return $tenant instanceof Brand ? $tenant : null;
    }
}
