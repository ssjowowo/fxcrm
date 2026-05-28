<?php

namespace Tests\Feature\Health;

use Tests\TestCase;

class HealthEndpointsTest extends TestCase
{
    public function test_live_returns_ok(): void
    {
        $response = $this->getJson('/health/live');

        $response->assertStatus(200);
        $response->assertJson(['status' => 'ok']);
    }

    public function test_ready_returns_status(): void
    {
        $response = $this->getJson('/health/ready');

        $this->assertContains($response->status(), [200, 503]);
        $response->assertJsonStructure(['status', 'checks']);
    }

    public function test_deep_requires_auth(): void
    {
        $response = $this->getJson('/health/deep');

        $this->assertContains($response->status(), [401, 403]);
    }

    public function test_deep_returns_state_when_authenticated(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->getJson('/health/deep');

        $this->assertContains($response->status(), [200, 503]);
        $response->assertJsonStructure(['status', 'checks']);
    }
}
