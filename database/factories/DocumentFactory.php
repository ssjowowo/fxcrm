<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Client;
use App\Models\Document;
use App\Models\DocumentType;
use App\States\Document\Uploaded;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Document> */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        return [
            'brand_id' => Brand::factory(),
            'document_type_id' => DocumentType::factory(),
            'subject_type' => Client::class,
            'subject_id' => Client::factory(),
            'purpose' => 'identity_proof',
            'status' => Uploaded::class,
            'uploaded_at' => now(),
        ];
    }
}
