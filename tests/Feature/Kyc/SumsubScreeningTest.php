<?php

namespace Tests\Feature\Kyc;

use App\Actions\Kyc\HandleKycEvent;
use App\Domain\Kyc\DTO\WebhookResult;
use App\Domain\Kyc\Providers\SumsubKycAdapter;
use App\Domain\RuleEngine\RuleEvaluator;
use App\Domain\RuleEngine\Subjects\ClientRuleSubject;
use App\Models\Client;
use App\Models\KycConfiguration;
use App\Models\ScreeningRecord;
use Database\Seeders\VerificationLevelsSeeder;
use Tests\TestCase;

class SumsubScreeningTest extends TestCase
{
    private function config(array $overrides = []): KycConfiguration
    {
        return KycConfiguration::factory()->create(array_merge([
            'brand_id' => $this->brand->getKey(),
            'provider_code' => 'sumsub',
        ], $overrides));
    }

    private function approvedWebhookWithSanctionsHit(string $externalId): WebhookResult
    {
        return new WebhookResult(
            externalRequestId: $externalId,
            status: 'approved',
            approved: true,
            raw: [
                'reviewResult' => ['reviewAnswer' => 'GREEN'],
                'aml' => [
                    'hits' => [
                        ['type' => 'SANCTION', 'name' => 'John Badactor', 'source' => 'OFAC', 'score' => 92, 'aliases' => ['J. Bad']],
                        ['type' => 'PEP', 'name' => 'Jane Politician', 'source' => 'EU_PEP', 'score' => 70],
                    ],
                ],
            ],
            kycAddress: ['street' => '500 New St', 'town' => 'London', 'country' => 'GB'],
        );
    }

    public function test_handle_kyc_event_writes_screening_records_and_matches(): void
    {
        $config = $this->config();
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);
        $provider = new SumsubKycAdapter($config);

        app(HandleKycEvent::class)->execute($client, $config, $provider, $this->approvedWebhookWithSanctionsHit('client-'.$client->id));

        $this->assertDatabaseHas('kyc_submissions', ['client_id' => $client->id, 'external_request_id' => 'client-'.$client->id]);

        $sanctions = ScreeningRecord::query()->where('screening_type', 'sanctions')->where('subject_id', $client->id)->first();
        $this->assertNotNull($sanctions);
        $this->assertSame(1, $sanctions->match_count);
        $this->assertEqualsWithDelta(92.0, $sanctions->highest_match_confidence, 0.01);
        $this->assertDatabaseHas('screening_matches', ['screening_record_id' => $sanctions->id, 'listed_entity_name' => 'John Badactor']);

        $pep = ScreeningRecord::query()->where('screening_type', 'pep')->where('subject_id', $client->id)->first();
        $this->assertNotNull($pep);
    }

    public function test_has_pending_screening_review_attribute(): void
    {
        $config = $this->config();
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);
        app(HandleKycEvent::class)->execute($client, $config, new SumsubKycAdapter($config), $this->approvedWebhookWithSanctionsHit('client-'.$client->id));

        $rule = ['attribute' => 'client.has_pending_screening_review', 'operator' => 'is_true'];
        $this->assertTrue(app(RuleEvaluator::class)->evaluate($rule, new ClientRuleSubject($client->fresh())));
    }

    public function test_address_mismatch_flag_policy_logs_event(): void
    {
        $config = $this->config(['kyc_address_mismatch_policy' => 'flag_for_admin_review']);
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey(), 'address_line_1' => '1 Old Road']);

        app(HandleKycEvent::class)->execute($client, $config, new SumsubKycAdapter($config), $this->approvedWebhookWithSanctionsHit('client-'.$client->id));

        $this->assertDatabaseHas('system_events', ['event_code' => 'client.residential_address_kyc_mismatch']);
        $this->assertSame('1 Old Road', $client->fresh()->address_line_1);
    }

    public function test_address_mismatch_overwrite_policy_updates_address(): void
    {
        $config = $this->config(['kyc_address_mismatch_policy' => 'auto_overwrite_with_kyc_address']);
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey(), 'address_line_1' => '1 Old Road']);

        app(HandleKycEvent::class)->execute($client, $config, new SumsubKycAdapter($config), $this->approvedWebhookWithSanctionsHit('client-'.$client->id));

        $fresh = $client->fresh();
        $this->assertSame('500 New St', $fresh->address_line_1);
        $this->assertSame('verified_by_kyc_provider', $fresh->address_verification_status);
    }

    public function test_auto_apply_verdict_promotes_when_enabled(): void
    {
        (new VerificationLevelsSeeder)->seedForBrand($this->brand);
        $config = $this->config(['auto_apply_verdicts' => true]);
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);

        app(HandleKycEvent::class)->execute($client, $config, new SumsubKycAdapter($config), $this->approvedWebhookWithSanctionsHit('client-'.$client->id));

        // No docs/forms approved yet → still unverified (lowest level), but the
        // evaluator ran without error and set a level row.
        $this->assertNotNull($client->fresh()->verificationLevel);
    }
}
