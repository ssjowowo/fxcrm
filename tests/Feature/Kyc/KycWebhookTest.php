<?php

namespace Tests\Feature\Kyc;

use App\Models\Client;
use App\Models\KycConfiguration;
use App\Models\KycSubmission;
use Tests\TestCase;

class KycWebhookTest extends TestCase
{
    private function config(): KycConfiguration
    {
        return KycConfiguration::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'provider_code' => 'sumsub',
            'credentials_encrypted_json' => ['app_token' => 'sbx:test', 'secret_key' => 'webhook-secret'],
            'is_active' => true,
        ]);
    }

    public function test_signed_webhook_creates_submission_and_screening(): void
    {
        $this->config();
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);

        $payload = [
            'applicantId' => 'client-'.$client->id,
            'reviewResult' => ['reviewAnswer' => 'GREEN'],
            'aml' => ['hits' => [['type' => 'SANCTION', 'name' => 'Bad Person', 'source' => 'OFAC', 'score' => 95]]],
        ];
        $body = json_encode($payload);
        $digest = hash_hmac('sha256', $body, 'webhook-secret');

        $response = $this->call(
            'POST',
            "/webhooks/kyc/sumsub/{$this->brand->slug}",
            [], [], [],
            ['HTTP_X-Payload-Digest' => $digest, 'CONTENT_TYPE' => 'application/json'],
            $body,
        );

        $response->assertOk();
        $this->assertDatabaseHas('kyc_submissions', ['client_id' => $client->id]);
        $this->assertDatabaseHas('screening_records', ['subject_id' => $client->id, 'screening_type' => 'sanctions']);
    }

    public function test_bad_signature_is_rejected(): void
    {
        $this->config();
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);

        $body = json_encode(['applicantId' => 'client-'.$client->id, 'reviewResult' => ['reviewAnswer' => 'GREEN']]);

        $response = $this->call(
            'POST',
            "/webhooks/kyc/sumsub/{$this->brand->slug}",
            [], [], [],
            ['HTTP_X-Payload-Digest' => 'wrong-digest', 'CONTENT_TYPE' => 'application/json'],
            $body,
        );

        $response->assertForbidden();
        $this->assertDatabaseMissing('kyc_submissions', ['client_id' => $client->id]);
    }

    public function test_reconcile_command_runs(): void
    {
        $this->config();
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);
        KycSubmission::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'client_id' => $client->id,
            'finalized_at' => null,
        ]);

        $this->artisan('kyc:reconcile')->assertExitCode(0);
    }
}
