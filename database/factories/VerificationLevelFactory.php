<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\VerificationLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<VerificationLevel> */
class VerificationLevelFactory extends Factory
{
    protected $model = VerificationLevel::class;

    public function definition(): array
    {
        return [
            'brand_id' => Brand::factory(),
            'code' => $this->faker->unique()->randomElement(['unverified', 'basic', 'full', 'enhanced']),
            'name' => ['en' => 'Level'],
            'priority' => $this->faker->numberBetween(1, 5),
            'required_documents_json' => [],
            'required_form_codes_json' => [],
        ];
    }
}
