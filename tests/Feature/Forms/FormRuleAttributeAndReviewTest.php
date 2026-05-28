<?php

namespace Tests\Feature\Forms;

use App\Actions\Forms\ReviewSubmissionAction;
use App\Domain\RuleEngine\RuleEvaluator;
use App\Domain\RuleEngine\Subjects\ClientRuleSubject;
use App\Models\Client;
use App\Models\Form;
use App\Models\FormSubmission;
use App\States\FormSubmission\Submitted;
use App\States\FormSubmission\UnderReview;
use Tests\TestCase;

class FormRuleAttributeAndReviewTest extends TestCase
{
    private function scenario(): array
    {
        $form = Form::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'code' => 'client_information',
        ]);
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);
        $submission = FormSubmission::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'form_id' => $form->getKey(),
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
            'status' => Submitted::class,
        ]);

        return [$client, $submission];
    }

    public function test_submitted_form_attribute_true_after_submission(): void
    {
        [$client] = $this->scenario();

        $rule = ['attribute' => 'client.submitted_form.client_information', 'operator' => 'is_true'];
        $this->assertTrue(app(RuleEvaluator::class)->evaluate($rule, new ClientRuleSubject($client)));
    }

    public function test_form_status_attribute_reflects_approval(): void
    {
        [$client, $submission] = $this->scenario();
        $this->actingAs($this->superAdmin);

        app(ReviewSubmissionAction::class)->execute($submission, $this->superAdmin, 'approved', 'looks good');

        $rule = ['attribute' => 'client.form_status.client_information', 'operator' => 'equals', 'value' => 'approved'];
        $this->assertTrue(app(RuleEvaluator::class)->evaluate($rule, new ClientRuleSubject($client->fresh())));
    }

    public function test_review_records_decision_and_event(): void
    {
        [, $submission] = $this->scenario();
        $this->actingAs($this->superAdmin);

        $submission->status->transitionTo(UnderReview::class);
        $result = app(ReviewSubmissionAction::class)->execute($submission->fresh(), $this->superAdmin, 'rejected', 'missing info');

        $this->assertSame('rejected', $result->decision);
        $this->assertNotNull($result->reviewed_at);
        $this->assertDatabaseHas('system_events', ['event_code' => 'form.submission_rejected']);
    }
}
