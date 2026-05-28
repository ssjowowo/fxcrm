<?php

namespace Tests\Feature\Onboarding;

use App\Http\Middleware\EnsureOnboardingComplete;
use App\Models\BrandOnboardingSetting;
use App\Models\Client;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Tests\TestCase;

class PortalGateTest extends TestCase
{
    private function runGate(Client $client): \Symfony\Component\HttpFoundation\Response
    {
        $this->actingAs($client, 'portal');
        Filament::setCurrentPanel('portal');
        Filament::setTenant($this->brand, isQuiet: true);

        $request = Request::create('/portal/'.$this->brand->slug.'/dashboard', 'GET');

        return app(EnsureOnboardingComplete::class)->handle($request, fn ($r) => response('ok'));
    }

    public function test_hard_redirect_blocks_incomplete_onboarding(): void
    {
        BrandOnboardingSetting::forBrand($this->brand->getKey())->update(['portal_gate_mode' => 'hard_redirect']);
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey(), 'has_completed_onboarding' => false]);

        $response = $this->runGate($client);
        $this->assertSame(302, $response->getStatusCode());
    }

    public function test_soft_banner_allows_access(): void
    {
        BrandOnboardingSetting::forBrand($this->brand->getKey())->update(['portal_gate_mode' => 'soft_banner']);
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey(), 'has_completed_onboarding' => false]);

        $response = $this->runGate($client);
        $this->assertSame('ok', $response->getContent());
    }

    public function test_completed_client_passes_through(): void
    {
        BrandOnboardingSetting::forBrand($this->brand->getKey())->update(['portal_gate_mode' => 'hard_redirect']);
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey(), 'has_completed_onboarding' => true]);

        $response = $this->runGate($client);
        $this->assertSame('ok', $response->getContent());
    }
}
