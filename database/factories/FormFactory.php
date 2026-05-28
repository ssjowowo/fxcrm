<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Form;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Form>
 */
class FormFactory extends Factory
{
    protected $model = Form::class;

    public function definition(): array
    {
        $code = Str::snake($this->faker->unique()->words(2, true));

        return [
            'brand_id' => Brand::factory(),
            'code' => $code,
            'name' => ['en' => Str::headline($code)],
            'description' => ['en' => $this->faker->sentence()],
            'version' => 1,
            'status' => 'draft',
            'field_definitions_json' => [
                [
                    'field_code' => 'full_name',
                    'type' => 'text',
                    'label' => ['en' => 'Full name'],
                    'helper_text' => ['en' => ''],
                    'is_required' => true,
                    'validation_rules_json' => ['max' => '255'],
                    'position' => 0,
                ],
            ],
            'submission_workflow_json' => null,
            'is_compliance_tagged' => false,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => 'published']);
    }

    /**
     * Append a select field with options (handy for option/mapping tests).
     */
    public function withSelect(): static
    {
        return $this->state(fn (array $attributes) => [
            'field_definitions_json' => array_merge($attributes['field_definitions_json'] ?? [], [
                [
                    'field_code' => 'experience',
                    'type' => 'select',
                    'label' => ['en' => 'Experience'],
                    'helper_text' => ['en' => ''],
                    'is_required' => true,
                    'options' => [
                        ['value' => 'beginner', 'label' => 'Beginner'],
                        ['value' => 'advanced', 'label' => 'Advanced'],
                    ],
                    'validation_rules_json' => [],
                    'position' => 1,
                ],
            ]),
        ]);
    }
}
