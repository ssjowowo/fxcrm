<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Client;
use App\Models\DocumentRequirement;
use App\Models\DocumentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DocumentRequirement> */
class DocumentRequirementFactory extends Factory
{
    protected $model = DocumentRequirement::class;

    public function definition(): array
    {
        return [
            'brand_id' => Brand::factory(),
            'subject_type' => Client::class,
            'document_type_id' => DocumentType::factory(),
            'purpose' => 'identity_proof',
            'rules_json' => null,
        ];
    }
}
