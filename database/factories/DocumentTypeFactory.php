<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\DocumentType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<DocumentType> */
class DocumentTypeFactory extends Factory
{
    protected $model = DocumentType::class;

    public function definition(): array
    {
        $code = Str::snake($this->faker->unique()->word());

        return [
            'brand_id' => Brand::factory(),
            'code' => $code,
            'name' => ['en' => Str::headline($code)],
            'description' => ['en' => $this->faker->sentence()],
            'allowed_mime_types_json' => ['image/jpeg', 'application/pdf'],
            'max_size_bytes' => 10485760,
            'requires_expiry' => false,
            'expiry_warning_days' => null,
        ];
    }
}
