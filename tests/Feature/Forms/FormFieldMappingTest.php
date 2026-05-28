<?php

namespace Tests\Feature\Forms;

use App\Actions\Forms\ReviewSubmissionAction;
use App\Models\Client;
use App\Models\CustomField;
use App\Models\Form;
use App\Models\FormSubmission;
use App\States\FormSubmission\Submitted;
use Filament\Facades\Filament;
use Tests\TestCase;

class FormFieldMappingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);

        CustomField::create([
            'brand_id' => $this->brand->getKey(),
            'model_type' => Client::class,
            'code' => 'fav_color',
            'label_translatable_json' => ['en' => 'Favourite colour'],
            'type' => 'text',
            'is_active' => true,
            'position' => 0,
            'section' => 'custom_fields',
            'column_span' => 2,
        ]);
    }

    private function mappingForm(): Form
    {
        return Form::factory()->published()->create([
            'brand_id' => $this->brand->getKey(),
            'code' => 'profile_capture',
            'field_definitions_json' => [
                ['field_code' => 'first_name', 'type' => 'text', 'label' => ['en' => 'First name'], 'is_required' => true, 'mapping' => 'col:first_name', 'position' => 0],
                ['field_code' => 'last_name', 'type' => 'text', 'label' => ['en' => 'Last name'], 'is_required' => false, 'mapping' => 'col:last_name', 'position' => 1],
                ['field_code' => 'colour', 'type' => 'text', 'label' => ['en' => 'Colour'], 'mapping' => 'custom:fav_color', 'position' => 2],
                ['field_code' => 'gone', 'type' => 'text', 'label' => ['en' => 'Gone'], 'mapping' => 'custom:missing_field', 'position' => 3],
                ['field_code' => 'residence', 'type' => 'address', 'label' => ['en' => 'Residence'], 'mapping' => 'address', 'position' => 4],
            ],
        ]);
    }

    private function submission(Form $form, Client $client, array $data): FormSubmission
    {
        return FormSubmission::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'form_id' => $form->getKey(),
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
            'status' => Submitted::class,
            'data_json' => $data,
        ]);
    }

    public function test_approval_copies_mapped_answers_onto_client(): void
    {
        $form = $this->mappingForm();
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);

        $submission = $this->submission($form, $client, [
            'first_name' => 'Mapped Jane',
            'last_name' => '',
            'colour' => 'blue',
            'gone' => 'ignored',
            'residence' => [
                'address_line_1' => '10 New Street',
                'city' => 'London',
                'postal_code' => 'EC1A 1BB',
                'country_code' => 'GB',
            ],
        ]);
        $originalLastName = $client->last_name;

        app(ReviewSubmissionAction::class)->execute($submission, $this->superAdmin, 'approved');

        $fresh = $client->fresh();
        $this->assertSame('Mapped Jane', $fresh->first_name);
        $this->assertSame($originalLastName, $fresh->last_name, 'blank answers must not clobber existing data');
        $this->assertSame('blue', $fresh->customField('fav_color'));
        $this->assertSame('10 New Street', $fresh->address_line_1);
        $this->assertSame('London', $fresh->city);
        $this->assertSame('GB', $fresh->country_code);

        $this->assertDatabaseHas('system_events', ['event_code' => 'client.profile_updated_from_form']);
    }

    public function test_rejection_copies_nothing(): void
    {
        $form = $this->mappingForm();
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey(), 'first_name' => 'Original']);

        $submission = $this->submission($form, $client, ['first_name' => 'Should Not Apply']);

        app(ReviewSubmissionAction::class)->execute($submission, $this->superAdmin, 'rejected');

        $this->assertSame('Original', $client->fresh()->first_name);
    }
}
