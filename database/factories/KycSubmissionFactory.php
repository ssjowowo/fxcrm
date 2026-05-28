<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Client;
use App\Models\KycSubmission;
use App\States\KycSubmission\Pending;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<KycSubmission> */
class KycSubmissionFactory extends Factory
{
    protected $model = KycSubmission::class;

    public function definition(): array
    {
        return [
            'brand_id' => Brand::factory(),
            'client_id' => Client::factory(),
            'kyc_configuration_id' => null,
            'external_request_id' => $this->faker->uuid(),
            'status' => Pending::class,
            'raw_result_encrypted_json' => null,
        ];
    }
}
