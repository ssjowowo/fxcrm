<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Client;
use App\Models\Form;
use App\Models\FormSubmission;
use App\States\FormSubmission\Draft;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FormSubmission>
 */
class FormSubmissionFactory extends Factory
{
    protected $model = FormSubmission::class;

    public function definition(): array
    {
        return [
            'brand_id' => Brand::factory(),
            'form_id' => Form::factory(),
            'version_at_submission' => 1,
            'subject_type' => Client::class,
            'subject_id' => Client::factory(),
            'status' => Draft::class,
            'data_json' => [],
            'submitted_at' => null,
            'reviewed_by_user_id' => null,
            'reviewed_at' => null,
            'review_notes' => null,
            'decision' => null,
        ];
    }
}
