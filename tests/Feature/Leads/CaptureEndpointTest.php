<?php

namespace Tests\Feature\Leads;

use App\Models\SystemEvent;
use Tests\TestCase;

class CaptureEndpointTest extends TestCase
{
    public function test_happy_path_creates_lead_attribution_and_event(): void
    {
        $response = $this->postJson(
            "/api/portal/v1/{$this->brand->slug}/leads/capture",
            [
                'email' => 'capture@test.test',
                'country_code' => 'GB',
                'utm_source' => 'paid_social',
                'utm_campaign' => 'launch',
            ],
        );

        $response->assertStatus(201);
        $response->assertJsonStructure(['lead_id']);

        $this->assertDatabaseHas('leads', ['email' => 'capture@test.test', 'country_code' => 'GB']);
        $this->assertDatabaseHas('lead_attributions', ['utm_source' => 'paid_social', 'utm_campaign' => 'launch']);
        $this->assertSame(1, SystemEvent::query()->where('event_code', 'lead.captured')->count());
    }

    public function test_validation_rejects_missing_country(): void
    {
        $response = $this->postJson(
            "/api/portal/v1/{$this->brand->slug}/leads/capture",
            ['email' => 'noc@test.test'],
        );

        $response->assertStatus(422);
        $response->assertJsonPath('error.code', 'VALIDATION_FAILED');
    }

    public function test_unknown_brand_returns_brand_not_found_envelope(): void
    {
        $response = $this->postJson(
            '/api/portal/v1/unknown/leads/capture',
            ['email' => 'x@test.test', 'country_code' => 'GB'],
        );

        $response->assertStatus(404);
        $response->assertJsonPath('error.code', 'BRAND_NOT_FOUND');
    }
}
