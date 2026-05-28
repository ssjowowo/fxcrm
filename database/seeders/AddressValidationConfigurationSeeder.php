<?php

namespace Database\Seeders;

use App\Models\AddressValidationConfiguration;
use App\Models\Brand;
use Illuminate\Database\Seeder;

class AddressValidationConfigurationSeeder extends Seeder
{
    public function run(): void
    {
        Brand::query()->each(function (Brand $brand): void {
            AddressValidationConfiguration::query()->firstOrCreate(
                ['brand_id' => $brand->getKey(), 'provider_code' => 'none'],
                [
                    'display_name' => 'None (format only)',
                    'is_active' => true,
                ],
            );
        });
    }
}
