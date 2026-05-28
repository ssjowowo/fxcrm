<?php

namespace Database\Seeders;

use App\Actions\Documents\ReviewDocumentAction;
use App\Actions\Forms\ReviewSubmissionAction;
use App\Models\Brand;
use App\Models\Call;
use App\Models\Client;
use App\Models\ClientOnboardingProgress;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\KycSubmission;
use App\Models\Lead;
use App\Models\LeadAttribution;
use App\Models\Note;
use App\Models\OnboardingFlow;
use App\Models\Reminder;
use App\Models\ScreeningRecord;
use App\Models\Task;
use App\Models\User;
use App\Services\Verification\VerificationLevelEvaluator;
use App\States\Document\Uploaded;
use App\States\FormSubmission\Submitted;
use App\States\KycSubmission\Approved as KycApproved;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Dev-only fixture seeder. Generates leads + clients and the full spread of
 * related records (attributions, activities, forms, documents, onboarding,
 * KYC, screening) for local testing. Idempotent: skips when demo data exists.
 *
 * Run with: vendor/bin/sail artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    private const DEMO_DOMAIN = '@demo.test';

    public function run(): void
    {
        Brand::query()->each(fn (Brand $brand) => $this->seedForBrand($brand));
    }

    public function seedForBrand(Brand $brand): void
    {
        if (Lead::withoutGlobalScopes()->where('email', 'like', '%'.self::DEMO_DOMAIN)->where('brand_id', $brand->getKey())->exists()) {
            $this->command?->warn("Demo data already present for brand {$brand->slug} — skipping.");

            return;
        }

        $agent = $this->agentFor($brand);

        // --- Leads (un-converted) with attribution + a couple activities ---
        for ($i = 1; $i <= 8; $i++) {
            $lead = Lead::create([
                'brand_id' => $brand->getKey(),
                'first_name' => fake()->firstName(),
                'last_name' => fake()->lastName(),
                'email' => 'lead'.$i.self::DEMO_DOMAIN,
                'phone' => fake()->e164PhoneNumber(),
                'status' => fake()->randomElement(['new', 'contacted', 'qualified']),
                'country_code' => fake()->randomElement(['GB', 'DE', 'FR', 'CY', 'ES']),
                'city' => fake()->city(),
            ]);

            LeadAttribution::create([
                'lead_id' => $lead->getKey(),
                'brand_id' => $brand->getKey(),
                'utm_source' => fake()->randomElement(['google', 'facebook', 'newsletter', 'affiliate']),
                'utm_medium' => fake()->randomElement(['cpc', 'organic', 'email']),
                'utm_campaign' => fake()->randomElement(['spring_promo', 'brand', 'retargeting']),
                'landing_page' => 'https://example.test/signup',
                'captured_at' => now()->subDays(rand(1, 30)),
            ]);

            $this->activitiesFor($lead, $brand, $agent, notes: rand(0, 2), reminders: rand(0, 1), tasks: rand(0, 1), calls: rand(0, 2));
        }

        // --- Clients with full M2 journey ---
        $form = Form::withoutGlobalScopes()->where('brand_id', $brand->getKey())->where('code', 'client_information')->first();
        $passport = DocumentType::withoutGlobalScopes()->where('brand_id', $brand->getKey())->where('code', 'passport')->first();
        $utility = DocumentType::withoutGlobalScopes()->where('brand_id', $brand->getKey())->where('code', 'proof_of_address_utility')->first();
        $flow = OnboardingFlow::withoutGlobalScopes()->where('brand_id', $brand->getKey())->where('code', 'default')->first();

        for ($i = 1; $i <= 6; $i++) {
            $client = Client::create([
                'brand_id' => $brand->getKey(),
                'first_name' => fake()->firstName(),
                'last_name' => fake()->lastName(),
                'email' => 'client'.$i.self::DEMO_DOMAIN,
                'password' => Hash::make('password'),
                'phone' => fake()->e164PhoneNumber(),
                'locale' => 'en',
                'country_code' => fake()->randomElement(['GB', 'DE', 'FR', 'CY']),
                'address_line_1' => fake()->streetAddress(),
                'city' => fake()->city(),
                'postal_code' => fake()->postcode(),
                'has_completed_onboarding' => $i <= 3,
            ]);

            // Stage of journey grows with $i: 1-2 fully verified, 3-4 mid, 5-6 fresh.
            $stage = match (true) {
                $i <= 2 => 'verified',
                $i <= 4 => 'in_review',
                default => 'fresh',
            };

            if ($form) {
                $this->formSubmissionFor($client, $form, $brand, $agent, $stage);
            }

            if ($passport && $utility) {
                $this->documentsFor($client, $brand, $agent, $passport, $utility, $stage);
            }

            if ($flow) {
                $this->onboardingFor($client, $flow, $brand, $stage);
            }

            $this->kycAndScreeningFor($client, $brand, $stage);

            // Re-evaluate verification level off the approved docs/forms.
            app(VerificationLevelEvaluator::class)->evaluate($client);

            $this->activitiesFor($client, $brand, $agent, notes: rand(1, 3), reminders: rand(0, 2), tasks: rand(0, 2), calls: rand(0, 3));
        }

        $this->command?->info("Seeded demo leads + clients for brand {$brand->slug}.");
    }

    private function agentFor(Brand $brand): User
    {
        $user = User::query()
            ->whereHas('brands', fn ($q) => $q->where('brands.id', $brand->getKey()))
            ->first();

        return $user ?? User::query()->firstOrFail();
    }

    private function activitiesFor(object $subject, Brand $brand, User $agent, int $notes, int $reminders, int $tasks, int $calls): void
    {
        for ($n = 0; $n < $notes; $n++) {
            Note::create([
                'brand_id' => $brand->getKey(),
                'subject_type' => $subject::class,
                'subject_id' => $subject->getKey(),
                'created_by_user_id' => $agent->getKey(),
                'body' => '<p>'.fake()->sentence().'</p>',
                'pinned_at' => fake()->boolean(20) ? now() : null,
            ]);
        }

        for ($n = 0; $n < $reminders; $n++) {
            Reminder::create([
                'brand_id' => $brand->getKey(),
                'subject_type' => $subject::class,
                'subject_id' => $subject->getKey(),
                'created_by_user_id' => $agent->getKey(),
                'assigned_to_user_id' => $agent->getKey(),
                'body' => fake()->sentence(),
                'due_at' => now()->addDays(rand(1, 14)),
            ]);
        }

        for ($n = 0; $n < $tasks; $n++) {
            Task::create([
                'brand_id' => $brand->getKey(),
                'subject_type' => $subject::class,
                'subject_id' => $subject->getKey(),
                'created_by_user_id' => $agent->getKey(),
                'assigned_to_user_id' => $agent->getKey(),
                'title' => fake()->randomElement(['Follow up', 'Verify documents', 'Welcome call', 'Review profile']),
                'priority' => fake()->randomElement(['low', 'normal', 'high', 'urgent']),
                'status' => fake()->randomElement(['todo', 'in_progress', 'done']),
                'due_at' => now()->addDays(rand(1, 10)),
            ]);
        }

        for ($n = 0; $n < $calls; $n++) {
            $started = now()->subDays(rand(0, 20))->subHours(rand(0, 12));
            Call::create([
                'brand_id' => $brand->getKey(),
                'subject_type' => $subject::class,
                'subject_id' => $subject->getKey(),
                'agent_user_id' => $agent->getKey(),
                'direction' => fake()->randomElement(['inbound', 'outbound']),
                'started_at' => $started,
                'ended_at' => (clone $started)->addMinutes(rand(2, 25)),
                'outcome' => fake()->randomElement(['connected', 'voicemail', 'no_answer']),
                'summary' => fake()->sentence(),
            ]);
        }
    }

    private function formSubmissionFor(Client $client, Form $form, Brand $brand, User $agent, string $stage): void
    {
        $submission = FormSubmission::create([
            'brand_id' => $brand->getKey(),
            'form_id' => $form->getKey(),
            'version_at_submission' => $form->version,
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
            'status' => Submitted::class,
            'data_json' => [
                'first_name' => $client->first_name,
                'last_name' => $client->last_name,
                'date_of_birth' => fake()->date(),
            ],
            'submitted_at' => now()->subDays(rand(1, 10)),
        ]);

        if (in_array($stage, ['verified', 'in_review'], true)) {
            $submission->status->transitionTo(\App\States\FormSubmission\UnderReview::class);
        }

        if ($stage === 'verified') {
            app(ReviewSubmissionAction::class)->execute($submission->fresh(), $agent, 'approved', 'Demo auto-approval.');
        }
    }

    private function documentsFor(Client $client, Brand $brand, User $agent, DocumentType $passport, DocumentType $utility, string $stage): void
    {
        $id = Document::create([
            'brand_id' => $brand->getKey(),
            'document_type_id' => $passport->getKey(),
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
            'purpose' => 'identity_proof',
            'status' => Uploaded::class,
            'uploaded_at' => now()->subDays(rand(1, 8)),
        ]);

        $addr = Document::create([
            'brand_id' => $brand->getKey(),
            'document_type_id' => $utility->getKey(),
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
            'purpose' => 'proof_of_address',
            'status' => Uploaded::class,
            'uploaded_at' => now()->subDays(rand(1, 8)),
        ]);

        $action = app(ReviewDocumentAction::class);

        if ($stage === 'verified') {
            $action->execute($id, $agent, 'approved');
            $action->execute($addr, $agent, 'approved');
        } elseif ($stage === 'in_review') {
            $action->execute($id, $agent, 'approved');
            // address doc left under review
            $addr->status->transitionTo(\App\States\Document\UnderReview::class);
        }
    }

    private function onboardingFor(Client $client, OnboardingFlow $flow, Brand $brand, string $stage): void
    {
        ClientOnboardingProgress::create([
            'brand_id' => $brand->getKey(),
            'client_id' => $client->getKey(),
            'flow_id' => $flow->getKey(),
            'flow_version_at_entry' => $flow->version,
            'current_step_index' => $stage === 'verified' ? 2 : ($stage === 'in_review' ? 1 : 0),
            'completed_steps_json' => $stage === 'verified' ? ['client_info', 'documents'] : ($stage === 'in_review' ? ['client_info'] : []),
            'status' => $stage === 'verified' ? 'completed' : 'in_progress',
            'entered_at' => now()->subDays(rand(2, 12)),
            'completed_at' => $stage === 'verified' ? now()->subDays(rand(0, 2)) : null,
            'last_activity_at' => now()->subDays(rand(0, 3)),
        ]);
    }

    private function kycAndScreeningFor(Client $client, Brand $brand, string $stage): void
    {
        if ($stage === 'fresh') {
            return;
        }

        KycSubmission::create([
            'brand_id' => $brand->getKey(),
            'client_id' => $client->getKey(),
            'external_request_id' => 'client-'.$client->getKey(),
            'status' => $stage === 'verified' ? KycApproved::class : \App\States\KycSubmission\Processing::class,
            'finalized_at' => $stage === 'verified' ? now()->subDays(1) : null,
        ]);

        // One in three verified/in-review clients gets a screening hit to review.
        if (fake()->boolean(35)) {
            $record = ScreeningRecord::create([
                'brand_id' => $brand->getKey(),
                'subject_type' => Client::class,
                'subject_id' => $client->getKey(),
                'screening_type' => fake()->randomElement(['sanctions', 'pep']),
                'data_source' => 'kyc_bundled',
                'provider_code' => 'sumsub',
                'source_reference' => 'client-'.$client->getKey(),
                'status' => 'pending_review',
                'match_count' => 1,
                'highest_match_confidence' => fake()->numberBetween(60, 95),
                'screened_at' => now()->subDays(1),
                'triggered_by' => 'kyc_submission',
            ]);

            $record->matches()->create([
                'match_type' => 'name_match',
                'listed_entity_name' => fake()->name(),
                'listed_entity_aliases_json' => [],
                'listed_entity_source' => fake()->randomElement(['OFAC', 'EU', 'UN']),
                'match_confidence' => $record->highest_match_confidence,
                'match_details_json' => [],
                'status' => 'open',
            ]);
        }
    }
}
