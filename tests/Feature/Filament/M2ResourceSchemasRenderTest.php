<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Documents\Pages\CreateDocument;
use App\Filament\Resources\Documents\Pages\ViewDocument;
use App\Filament\Resources\DocumentTypes\Pages\CreateDocumentType;
use App\Filament\Resources\KycSubmissions\Pages\CreateKycSubmission;
use App\Filament\Resources\KycSubmissions\Pages\ViewKycSubmission;
use App\Filament\Resources\OnboardingFlows\Pages\CreateOnboardingFlow;
use App\Filament\Resources\VerificationLevels\Pages\CreateVerificationLevel;
use App\Models\Client;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\KycSubmission;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

class M2ResourceSchemasRenderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);
    }

    public function test_create_forms_render(): void
    {
        Livewire::test(CreateDocumentType::class)->assertSuccessful();
        Livewire::test(CreateVerificationLevel::class)->assertSuccessful();
        Livewire::test(CreateOnboardingFlow::class)->assertSuccessful();
        Livewire::test(CreateDocument::class)->assertSuccessful();
        Livewire::test(CreateKycSubmission::class)->assertSuccessful();
    }

    public function test_document_view_infolist_renders(): void
    {
        $type = DocumentType::factory()->create(['brand_id' => $this->brand->getKey()]);
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);
        $document = Document::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'document_type_id' => $type->getKey(),
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
        ]);

        Livewire::test(ViewDocument::class, ['record' => $document->getKey()])
            ->assertSuccessful()
            ->assertSee('Uploaded');
    }

    public function test_kyc_submission_view_infolist_renders(): void
    {
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);
        $submission = KycSubmission::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'client_id' => $client->getKey(),
        ]);

        Livewire::test(ViewKycSubmission::class, ['record' => $submission->getKey()])
            ->assertSuccessful()
            ->assertSee('Pending');
    }
}
