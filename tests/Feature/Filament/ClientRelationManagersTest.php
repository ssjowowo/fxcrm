<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Clients\RelationManagers\DocumentsRelationManager;
use App\Filament\Resources\Clients\RelationManagers\FormSubmissionsRelationManager;
use App\Filament\Resources\Clients\RelationManagers\KycSubmissionsRelationManager;
use App\Filament\Resources\Clients\RelationManagers\OnboardingProgressRelationManager;
use App\Filament\Resources\Clients\RelationManagers\ScreeningRecordsRelationManager;
use App\Filament\Resources\Clients\Pages\ViewClient;
use App\Models\Client;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\KycSubmission;
use App\Models\ScreeningRecord;
use App\States\FormSubmission\Submitted;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

class ClientRelationManagersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);
    }

    public function test_client_exposes_m2_relations(): void
    {
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\MorphMany::class, $client->formSubmissions());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\MorphMany::class, $client->documents());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $client->onboardingProgress());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $client->kycSubmissions());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\MorphMany::class, $client->screeningRecords());
    }

    public function test_form_submissions_relation_manager_lists_records(): void
    {
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);
        $form = Form::factory()->create(['brand_id' => $this->brand->getKey()]);
        $submission = FormSubmission::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'form_id' => $form->getKey(),
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
            'status' => Submitted::class,
        ]);

        Livewire::test(FormSubmissionsRelationManager::class, [
            'ownerRecord' => $client,
            'pageClass' => ViewClient::class,
        ])->assertCanSeeTableRecords([$submission]);
    }

    public function test_documents_relation_manager_lists_records(): void
    {
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);
        $type = DocumentType::factory()->create(['brand_id' => $this->brand->getKey()]);
        $doc = Document::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'document_type_id' => $type->getKey(),
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
        ]);

        Livewire::test(DocumentsRelationManager::class, [
            'ownerRecord' => $client,
            'pageClass' => ViewClient::class,
        ])->assertCanSeeTableRecords([$doc]);
    }

    public function test_calls_and_tasks_managers_render_with_records(): void
    {
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);

        $call = \App\Models\Call::create([
            'brand_id' => $this->brand->getKey(),
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
            'agent_user_id' => $this->superAdmin->getKey(),
            'direction' => 'outbound',
            'started_at' => now()->subHour(),
            'ended_at' => now(),
            'outcome' => 'connected',
            'summary' => 'Demo call',
        ]);

        $task = \App\Models\Task::create([
            'brand_id' => $this->brand->getKey(),
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
            'created_by_user_id' => $this->superAdmin->getKey(),
            'title' => 'Follow up',
            'priority' => 'high',
            'status' => 'todo',
        ]);

        Livewire::test(\App\Filament\Resources\Clients\RelationManagers\CallsRelationManager::class, [
            'ownerRecord' => $client, 'pageClass' => ViewClient::class,
        ])->assertCanSeeTableRecords([$call]);

        Livewire::test(\App\Filament\Resources\Clients\RelationManagers\TasksRelationManager::class, [
            'ownerRecord' => $client, 'pageClass' => ViewClient::class,
        ])->assertCanSeeTableRecords([$task]);
    }

    public function test_screening_and_kyc_and_onboarding_managers_render(): void
    {
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);
        $kyc = KycSubmission::factory()->create(['brand_id' => $this->brand->getKey(), 'client_id' => $client->getKey()]);
        $screening = ScreeningRecord::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
        ]);

        Livewire::test(KycSubmissionsRelationManager::class, ['ownerRecord' => $client, 'pageClass' => ViewClient::class])
            ->assertCanSeeTableRecords([$kyc]);
        Livewire::test(ScreeningRecordsRelationManager::class, ['ownerRecord' => $client, 'pageClass' => ViewClient::class])
            ->assertCanSeeTableRecords([$screening]);
        Livewire::test(OnboardingProgressRelationManager::class, ['ownerRecord' => $client, 'pageClass' => ViewClient::class])
            ->assertSuccessful();
    }

    public function test_view_action_opens_for_form_and_document_records(): void
    {
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);
        $form = Form::factory()->create(['brand_id' => $this->brand->getKey()]);
        $submission = FormSubmission::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'form_id' => $form->getKey(),
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
            'status' => Submitted::class,
            'data_json' => ['first_name' => 'Demo'],
        ]);
        $type = DocumentType::factory()->create(['brand_id' => $this->brand->getKey()]);
        $doc = Document::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'document_type_id' => $type->getKey(),
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
        ]);

        Livewire::test(FormSubmissionsRelationManager::class, ['ownerRecord' => $client, 'pageClass' => ViewClient::class])
            ->callTableAction('view', $submission)
            ->assertHasNoTableActionErrors();

        Livewire::test(DocumentsRelationManager::class, ['ownerRecord' => $client, 'pageClass' => ViewClient::class])
            ->callTableAction('view', $doc)
            ->assertHasNoTableActionErrors();
    }
}
