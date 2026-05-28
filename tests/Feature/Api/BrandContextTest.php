<?php

namespace Tests\Feature\Api;

use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BrandContextTest extends TestCase
{
    public function test_admin_health_resolves_brand_from_path(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $response = $this->getJson('/api/admin/v1/default/health');

        $response->assertStatus(200);
        $response->assertJsonPath('brand', 'default');
        $response->assertJsonPath('status', 'ok');
    }

    public function test_unknown_brand_returns_brand_not_found_envelope(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $response = $this->getJson('/api/admin/v1/unknown/health');

        $response->assertStatus(404);
        $response->assertJsonPath('error.code', 'BRAND_NOT_FOUND');
    }

    public function test_unauthenticated_request_returns_unauthenticated_envelope(): void
    {
        $response = $this->getJson('/api/admin/v1/default/health');

        $response->assertStatus(401);
        $response->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }
}
