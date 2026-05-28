<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\DocumentType;
use Illuminate\Database\Seeder;

class DocumentTypesSeeder extends Seeder
{
    public const TYPES = [
        ['code' => 'passport', 'name' => 'Passport', 'mimes' => ['image/jpeg', 'application/pdf'], 'requires_expiry' => true, 'warn' => 30],
        ['code' => 'national_id', 'name' => 'National ID', 'mimes' => ['image/jpeg', 'application/pdf'], 'requires_expiry' => true, 'warn' => 30],
        ['code' => 'drivers_license', 'name' => "Driver's License", 'mimes' => ['image/jpeg', 'application/pdf'], 'requires_expiry' => true, 'warn' => 30],
        ['code' => 'proof_of_address_utility', 'name' => 'Utility Bill', 'mimes' => ['image/jpeg', 'application/pdf'], 'requires_expiry' => false, 'warn' => null],
        ['code' => 'proof_of_address_bank', 'name' => 'Bank Statement', 'mimes' => ['application/pdf'], 'requires_expiry' => false, 'warn' => null],
        ['code' => 'selfie', 'name' => 'Selfie (Liveness)', 'mimes' => ['image/jpeg', 'video/mp4'], 'requires_expiry' => false, 'warn' => null],
    ];

    public function run(): void
    {
        Brand::query()->each(fn (Brand $brand) => $this->seedForBrand($brand));
    }

    public function seedForBrand(Brand $brand): void
    {
        foreach (self::TYPES as $type) {
            DocumentType::withoutGlobalScopes()->updateOrCreate(
                ['brand_id' => $brand->getKey(), 'code' => $type['code']],
                [
                    'name' => ['en' => $type['name']],
                    'allowed_mime_types_json' => $type['mimes'],
                    'max_size_bytes' => 10485760,
                    'requires_expiry' => $type['requires_expiry'],
                    'expiry_warning_days' => $type['warn'],
                ],
            );
        }
    }
}
