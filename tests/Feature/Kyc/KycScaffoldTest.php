<?php

namespace Tests\Feature\Kyc;

use App\Domain\Kyc\KycProviderRegistry;
use App\Domain\Kyc\Providers\NullKycProvider;
use App\Models\Client;
use App\Models\KycConfiguration;
use Illuminate\Http\Request;
use Tests\TestCase;

class KycScaffoldTest extends TestCase
{
    public function test_credentials_are_encrypted_at_rest(): void
    {
        $config = KycConfiguration::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'credentials_encrypted_json' => ['app_token' => 'sbx:secret', 'secret_key' => 'shh'],
        ]);

        // Cast round-trips to array.
        $this->assertSame('sbx:secret', $config->fresh()->credentials_encrypted_json['app_token']);

        // Raw DB value is not plaintext.
        $raw = \DB::table('kyc_configurations')->where('id', $config->getKey())->value('credentials_encrypted_json');
        $this->assertStringNotContainsString('sbx:secret', (string) $raw);
    }

    public function test_settings_toggles_persist(): void
    {
        $config = KycConfiguration::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'auto_apply_verdicts' => true,
            'kyc_address_mismatch_policy' => 'auto_overwrite_with_kyc_address',
        ]);

        $fresh = $config->fresh();
        $this->assertTrue($fresh->auto_apply_verdicts);
        $this->assertSame('auto_overwrite_with_kyc_address', $fresh->kyc_address_mismatch_policy);
    }

    public function test_null_provider_returns_url_and_noop_webhook(): void
    {
        $provider = app(KycProviderRegistry::class)->make('null');
        $this->assertInstanceOf(NullKycProvider::class, $provider);

        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);
        $this->assertIsString($provider->getHostedFlowUrl($client));

        $result = $provider->handleWebhook(Request::create('/webhooks/kyc/null', 'POST'));
        $this->assertFalse($result->approved);
    }
}
