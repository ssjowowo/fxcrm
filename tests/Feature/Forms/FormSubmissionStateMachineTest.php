<?php

namespace Tests\Feature\Forms;

use App\Models\Client;
use App\Models\Form;
use App\Models\FormSubmission;
use App\States\FormSubmission\Approved;
use App\States\FormSubmission\Draft;
use App\States\FormSubmission\Submitted;
use App\States\FormSubmission\UnderReview;
use Spatie\ModelStates\Exceptions\TransitionNotFound;
use Tests\TestCase;

class FormSubmissionStateMachineTest extends TestCase
{
    private function submission(): FormSubmission
    {
        $form = Form::factory()->create(['brand_id' => $this->brand->getKey()]);
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);

        return FormSubmission::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'form_id' => $form->getKey(),
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
            'status' => Draft::class,
        ]);
    }

    public function test_default_state_is_draft(): void
    {
        $this->assertTrue($this->submission()->status->equals(Draft::class));
    }

    public function test_legal_transition_path(): void
    {
        $s = $this->submission();
        $s->status->transitionTo(Submitted::class);
        $s->status->transitionTo(UnderReview::class);
        $s->status->transitionTo(Approved::class);

        $this->assertTrue($s->fresh()->status->equals(Approved::class));
    }

    public function test_illegal_transition_throws(): void
    {
        $this->expectException(TransitionNotFound::class);
        $this->submission()->status->transitionTo(Approved::class);
    }
}
