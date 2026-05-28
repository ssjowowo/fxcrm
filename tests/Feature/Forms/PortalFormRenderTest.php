<?php

namespace Tests\Feature\Forms;

use App\Filament\Portal\Pages\FormRender;
use App\Models\Client;
use App\Models\Form;
use App\Models\FormSubmission;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

class PortalFormRenderTest extends TestCase
{
    private function publishedForm(): Form
    {
        return Form::factory()->published()->create([
            'brand_id' => $this->brand->getKey(),
            'code' => 'client_information',
            'field_definitions_json' => [
                ['field_code' => 'full_name', 'type' => 'text', 'label' => ['en' => 'Full name'], 'is_required' => true, 'validation_rules_json' => ['max' => '80'], 'position' => 0],
            ],
        ]);
    }

    private function actingClient(): Client
    {
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);
        $this->actingAs($client, 'portal');
        Filament::setCurrentPanel('portal');
        Filament::setTenant($this->brand, isQuiet: true);

        return $client;
    }

    public function test_save_draft_then_submit_creates_submission(): void
    {
        $form = $this->publishedForm();
        $client = $this->actingClient();

        Livewire::test(FormRender::class, ['code' => 'client_information'])
            ->fillForm(['full_name' => 'Jane Trader'])
            ->call('saveDraft');

        $this->assertDatabaseHas('form_submissions', [
            'form_id' => $form->getKey(),
            'subject_id' => $client->getKey(),
            'status' => 'draft',
        ]);

        Livewire::test(FormRender::class, ['code' => 'client_information'])
            ->fillForm(['full_name' => 'Jane Trader'])
            ->call('submit');

        $submission = FormSubmission::query()->where('form_id', $form->getKey())->first();
        $this->assertSame('submitted', $submission->status->getValue());
        $this->assertNotNull($submission->submitted_at);
    }

    public function test_validation_blocks_submit_when_required_missing(): void
    {
        $this->publishedForm();
        $this->actingClient();

        Livewire::test(FormRender::class, ['code' => 'client_information'])
            ->fillForm(['full_name' => ''])
            ->call('submit');

        $this->assertDatabaseMissing('form_submissions', ['status' => 'submitted']);
    }

    private function selectAndAddressForm(): Form
    {
        return Form::factory()->published()->create([
            'brand_id' => $this->brand->getKey(),
            'code' => 'profile',
            'field_definitions_json' => [
                ['field_code' => 'experience', 'type' => 'select', 'label' => ['en' => 'Experience'], 'is_required' => true, 'options' => [
                    ['value' => 'beginner', 'label' => 'Beginner'],
                    ['value' => 'advanced', 'label' => 'Advanced'],
                ], 'position' => 0],
                ['field_code' => 'residence', 'type' => 'address', 'label' => ['en' => 'Residence'], 'is_required' => true, 'position' => 1],
            ],
        ]);
    }

    public function test_out_of_options_select_value_is_rejected(): void
    {
        $this->selectAndAddressForm();
        $this->actingClient();

        Livewire::test(FormRender::class, ['code' => 'profile'])
            ->fillForm([
                'experience' => 'not-an-option',
                'residence' => ['address_line_1' => '1 St', 'city' => 'London', 'postal_code' => 'EC1', 'country_code' => 'GB'],
            ])
            ->call('submit');

        $this->assertDatabaseMissing('form_submissions', ['status' => 'submitted']);
    }

    public function test_valid_select_and_address_submit_persists_nested_data(): void
    {
        $form = $this->selectAndAddressForm();
        $client = $this->actingClient();

        Livewire::test(FormRender::class, ['code' => 'profile'])
            ->fillForm([
                'experience' => 'beginner',
                'residence' => ['address_line_1' => '10 New Street', 'city' => 'London', 'postal_code' => 'EC1A 1BB', 'country_code' => 'GB'],
            ])
            ->call('submit');

        $submission = FormSubmission::query()->where('form_id', $form->getKey())->first();
        $this->assertNotNull($submission);
        $this->assertSame('submitted', $submission->status->getValue());
        $this->assertSame('beginner', $submission->data_json['experience']);
        $this->assertSame('10 New Street', $submission->data_json['residence']['address_line_1']);
    }
}
