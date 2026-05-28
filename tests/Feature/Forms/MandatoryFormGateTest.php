<?php

namespace Tests\Feature\Forms;

use App\Http\Middleware\EnsureMandatoryFormsSubmitted;
use App\Models\BrandOnboardingSetting;
use App\Models\Client;
use App\Models\Form;
use App\Models\FormSubmission;
use App\States\FormSubmission\Submitted;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class MandatoryFormGateTest extends TestCase
{
    private function bootClient(): Client
    {
        $client = Client::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'country_code' => 'GB',
            'has_completed_onboarding' => true,
        ]);
        $this->actingAs($client, 'portal');
        Filament::setCurrentPanel('portal');
        Filament::setTenant($this->brand, isQuiet: true);

        return $client;
    }

    private function mandatoryForm(): Form
    {
        return Form::factory()->published()->create([
            'brand_id' => $this->brand->getKey(),
            'code' => 'must_submit',
            'mandatory_rules_json' => ['attribute' => 'client.country_code', 'operator' => 'equals', 'value' => 'GB'],
        ]);
    }

    private function runGate(): Response
    {
        $middleware = app(EnsureMandatoryFormsSubmitted::class);

        return $middleware->handle(
            Request::create('http://localhost/portal/'.$this->brand->slug),
            fn () => new Response('passed'),
        );
    }

    public function test_hard_redirect_blocks_until_submitted(): void
    {
        $form = $this->mandatoryForm();
        $client = $this->bootClient();

        $this->assertTrue($this->runGate()->isRedirect(), 'client with a pending mandatory form should be redirected');

        FormSubmission::factory()->create([
            'brand_id' => $this->brand->getKey(),
            'form_id' => $form->getKey(),
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
            'status' => Submitted::class,
        ]);

        $this->assertSame('passed', $this->runGate()->getContent());
    }

    public function test_soft_banner_never_redirects(): void
    {
        $this->mandatoryForm();
        $this->bootClient();

        BrandOnboardingSetting::forBrand($this->brand->getKey())->update(['portal_gate_mode' => 'soft_banner']);

        $this->assertSame('passed', $this->runGate()->getContent());
    }

    public function test_no_mandatory_forms_passes(): void
    {
        Form::factory()->published()->create(['brand_id' => $this->brand->getKey(), 'code' => 'optional_form']);
        $this->bootClient();

        $this->assertSame('passed', $this->runGate()->getContent());
    }
}
