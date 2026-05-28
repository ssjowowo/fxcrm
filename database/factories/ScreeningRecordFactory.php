<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Client;
use App\Models\ScreeningRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ScreeningRecord> */
class ScreeningRecordFactory extends Factory
{
    protected $model = ScreeningRecord::class;

    public function definition(): array
    {
        return [
            'brand_id' => Brand::factory(),
            'subject_type' => Client::class,
            'subject_id' => Client::factory(),
            'screening_type' => 'sanctions',
            'data_source' => 'kyc_bundled',
            'provider_code' => 'sumsub',
            'source_reference' => $this->faker->uuid(),
            'status' => 'pending_review',
            'match_count' => 0,
            'highest_match_confidence' => 0,
            'screened_at' => now(),
            'triggered_by' => 'kyc_submission',
        ];
    }
}
