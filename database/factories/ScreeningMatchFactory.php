<?php

namespace Database\Factories;

use App\Models\ScreeningMatch;
use App\Models\ScreeningRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ScreeningMatch> */
class ScreeningMatchFactory extends Factory
{
    protected $model = ScreeningMatch::class;

    public function definition(): array
    {
        return [
            'screening_record_id' => ScreeningRecord::factory(),
            'match_type' => 'name_match',
            'listed_entity_name' => $this->faker->name(),
            'listed_entity_aliases_json' => [],
            'listed_entity_source' => 'OFAC',
            'match_confidence' => $this->faker->numberBetween(50, 99),
            'match_details_json' => [],
            'status' => 'open',
        ];
    }
}
