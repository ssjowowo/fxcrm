<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Form;
use Illuminate\Database\Seeder;

class FormsSeeder extends Seeder
{
    public function run(): void
    {
        Brand::query()->each(fn (Brand $brand) => $this->seedForBrand($brand));
    }

    public function seedForBrand(Brand $brand): void
    {
        Form::withoutGlobalScopes()->updateOrCreate(
            ['brand_id' => $brand->getKey(), 'code' => 'client_information'],
            [
                'name' => ['en' => 'Client Information'],
                'description' => ['en' => 'Basic personal details we need to get you started.'],
                'version' => 1,
                'status' => 'published',
                'is_compliance_tagged' => false,
                'field_definitions_json' => [
                    ['field_code' => 'first_name', 'type' => 'text', 'label' => ['en' => 'First name'], 'helper_text' => ['en' => ''], 'is_required' => true, 'validation_rules_json' => ['max' => '80'], 'position' => 0],
                    ['field_code' => 'last_name', 'type' => 'text', 'label' => ['en' => 'Last name'], 'helper_text' => ['en' => ''], 'is_required' => true, 'validation_rules_json' => ['max' => '80'], 'position' => 1],
                    ['field_code' => 'date_of_birth', 'type' => 'date', 'label' => ['en' => 'Date of birth'], 'helper_text' => ['en' => ''], 'is_required' => true, 'validation_rules_json' => [], 'position' => 2],
                    ['field_code' => 'phone', 'type' => 'phone', 'label' => ['en' => 'Phone'], 'helper_text' => ['en' => ''], 'is_required' => false, 'validation_rules_json' => [], 'position' => 3],
                    ['field_code' => 'residential_address', 'type' => 'address', 'label' => ['en' => 'Residential address'], 'helper_text' => ['en' => ''], 'is_required' => true, 'validation_rules_json' => [], 'position' => 4],
                ],
                'submission_workflow_json' => null,
            ],
        );

        Form::withoutGlobalScopes()->updateOrCreate(
            ['brand_id' => $brand->getKey(), 'code' => 'risk_disclosure'],
            [
                'name' => ['en' => 'Risk Disclosure'],
                'description' => ['en' => 'Acknowledge the risks of trading leveraged products.'],
                'version' => 1,
                'status' => 'published',
                'is_compliance_tagged' => true,
                'field_definitions_json' => [
                    ['field_code' => 'acknowledged', 'type' => 'boolean', 'label' => ['en' => 'I understand and accept the risks'], 'helper_text' => ['en' => ''], 'is_required' => true, 'validation_rules_json' => [], 'position' => 0],
                ],
                'submission_workflow_json' => null,
            ],
        );
    }
}
