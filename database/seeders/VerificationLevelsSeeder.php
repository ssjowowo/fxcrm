<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\VerificationLevel;
use Illuminate\Database\Seeder;

class VerificationLevelsSeeder extends Seeder
{
    public const LEVELS = [
        ['code' => 'unverified', 'name' => 'Unverified', 'priority' => 1, 'docs' => [], 'forms' => []],
        ['code' => 'basic', 'name' => 'Basic', 'priority' => 2, 'docs' => [['document_type_code' => 'passport', 'purpose' => 'identity_proof']], 'forms' => ['client_information']],
        ['code' => 'full', 'name' => 'Full', 'priority' => 3, 'docs' => [['document_type_code' => 'passport', 'purpose' => 'identity_proof'], ['document_type_code' => 'proof_of_address_utility', 'purpose' => 'proof_of_address']], 'forms' => ['client_information']],
    ];

    public function run(): void
    {
        Brand::query()->each(fn (Brand $brand) => $this->seedForBrand($brand));
    }

    public function seedForBrand(Brand $brand): void
    {
        foreach (self::LEVELS as $level) {
            VerificationLevel::withoutGlobalScopes()->updateOrCreate(
                ['brand_id' => $brand->getKey(), 'code' => $level['code']],
                [
                    'name' => ['en' => $level['name']],
                    'priority' => $level['priority'],
                    'required_documents_json' => $level['docs'],
                    'required_form_codes_json' => $level['forms'],
                ],
            );
        }
    }
}
