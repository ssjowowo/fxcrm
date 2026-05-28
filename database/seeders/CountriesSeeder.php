<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\CountryJurisdiction;
use Illuminate\Database\Seeder;
use League\ISO3166\ISO3166;

class CountriesSeeder extends Seeder
{
    public function run(): void
    {
        $countries = (new ISO3166)->all();

        Brand::query()->each(function (Brand $brand) use ($countries): void {
            $rows = [];
            foreach ($countries as $country) {
                $rows[] = [
                    'brand_id' => $brand->getKey(),
                    'country_code' => $country['alpha2'],
                    'jurisdiction_id' => null,
                    'is_blocked_for_registration' => false,
                    'notes' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            CountryJurisdiction::query()->upsert(
                $rows,
                ['brand_id', 'country_code'],
                ['updated_at'],
            );
        });
    }
}
