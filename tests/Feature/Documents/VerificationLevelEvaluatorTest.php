<?php

namespace Tests\Feature\Documents;

use App\Actions\Documents\ReviewDocumentAction;
use App\Domain\RuleEngine\RuleEvaluator;
use App\Domain\RuleEngine\Subjects\ClientRuleSubject;
use App\Models\Client;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\VerificationLevel;
use App\Services\Verification\VerificationLevelEvaluator;
use App\States\Document\Uploaded;
use App\States\FormSubmission\Approved as FormApproved;
use Database\Seeders\VerificationLevelsSeeder;
use Tests\TestCase;

class VerificationLevelEvaluatorTest extends TestCase
{
    private function seedLevels(): void
    {
        (new VerificationLevelsSeeder)->seedForBrand($this->brand);
    }

    public function test_approving_documents_and_form_promotes_to_full(): void
    {
        $this->actingAs($this->superAdmin);
        $this->seedLevels();

        $passport = DocumentType::factory()->create(['brand_id' => $this->brand->getKey(), 'code' => 'passport']);
        $utility = DocumentType::factory()->create(['brand_id' => $this->brand->getKey(), 'code' => 'proof_of_address_utility']);
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);

        // Approved client_information form (required by basic + full).
        $form = Form::factory()->create(['brand_id' => $this->brand->getKey(), 'code' => 'client_information']);
        FormSubmission::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'form_id' => $form->getKey(),
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
            'status' => FormApproved::class,
        ]);

        $idDoc = Document::factory()->create([
            'brand_id' => $this->brand->getKey(), 'document_type_id' => $passport->getKey(),
            'subject_type' => Client::class, 'subject_id' => $client->getKey(),
            'purpose' => 'identity_proof', 'status' => Uploaded::class,
        ]);
        $addrDoc = Document::factory()->create([
            'brand_id' => $this->brand->getKey(), 'document_type_id' => $utility->getKey(),
            'subject_type' => Client::class, 'subject_id' => $client->getKey(),
            'purpose' => 'proof_of_address', 'status' => Uploaded::class,
        ]);

        $action = app(ReviewDocumentAction::class);
        $action->execute($idDoc, $this->superAdmin, 'approved');

        // After only ID approved → basic.
        $this->assertSame('basic', $client->fresh()->verificationLevelCode());

        $action->execute($addrDoc, $this->superAdmin, 'approved');

        // After address approved too → full.
        $this->assertSame('full', $client->fresh()->verificationLevelCode());
    }

    public function test_verification_level_rule_attribute(): void
    {
        $this->actingAs($this->superAdmin);
        $this->seedLevels();
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);

        app(VerificationLevelEvaluator::class)->evaluate($client);

        $rule = ['attribute' => 'client.verification_level', 'operator' => 'equals', 'value' => 'unverified'];
        $this->assertTrue(app(RuleEvaluator::class)->evaluate($rule, new ClientRuleSubject($client->fresh())));
    }

    public function test_has_document_dynamic_attribute(): void
    {
        $this->actingAs($this->superAdmin);
        $passport = DocumentType::factory()->create(['brand_id' => $this->brand->getKey(), 'code' => 'passport']);
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);
        Document::factory()->create([
            'brand_id' => $this->brand->getKey(), 'document_type_id' => $passport->getKey(),
            'subject_type' => Client::class, 'subject_id' => $client->getKey(),
            'purpose' => 'identity_proof', 'status' => \App\States\Document\Approved::class,
        ]);

        $rule = ['attribute' => 'client.has_document.passport.approved', 'operator' => 'is_true'];
        $this->assertTrue(app(RuleEvaluator::class)->evaluate($rule, new ClientRuleSubject($client)));
    }
}
