<?php

namespace Tests\Feature\Forms;

use App\Models\Form;
use App\Services\Forms\FormSubmissionValidator;
use Tests\TestCase;

class FormSubmissionValidatorTest extends TestCase
{
    private function form(): Form
    {
        return Form::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'field_definitions_json' => [
                ['field_code' => 'full_name', 'type' => 'text', 'label' => ['en' => 'Full name'], 'is_required' => true, 'validation_rules_json' => ['max' => '10'], 'position' => 0],
                ['field_code' => 'age', 'type' => 'number', 'label' => ['en' => 'Age'], 'is_required' => false, 'validation_rules_json' => ['min' => '18'], 'position' => 1],
                ['field_code' => 'email', 'type' => 'email', 'label' => ['en' => 'Email'], 'is_required' => true, 'validation_rules_json' => [], 'position' => 2],
            ],
        ]);
    }

    public function test_required_fields_fail_when_missing(): void
    {
        $v = app(FormSubmissionValidator::class)->make($this->form(), []);
        $this->assertTrue($v->fails());
        $this->assertArrayHasKey('data_json.full_name', $v->errors()->messages());
        $this->assertArrayHasKey('data_json.email', $v->errors()->messages());
    }

    public function test_max_and_email_rules_enforced(): void
    {
        $v = app(FormSubmissionValidator::class)->make($this->form(), [
            'full_name' => 'this name is way too long',
            'email' => 'not-an-email',
        ]);
        $this->assertTrue($v->fails());
        $this->assertArrayHasKey('data_json.full_name', $v->errors()->messages());
        $this->assertArrayHasKey('data_json.email', $v->errors()->messages());
    }

    public function test_valid_payload_passes(): void
    {
        $v = app(FormSubmissionValidator::class)->make($this->form(), [
            'full_name' => 'Jane Doe',
            'age' => 25,
            'email' => 'jane@example.test',
        ]);
        $this->assertFalse($v->fails());
    }
}
