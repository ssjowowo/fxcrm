<?php

namespace Tests\Feature\Api;

use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RequestIdTest extends TestCase
{
    public function test_response_includes_request_id_header(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $response = $this->getJson('/api/admin/v1/default/health');

        $response->assertStatus(200);
        $response->assertHeader('X-Request-ID');
    }

    public function test_provided_request_id_is_echoed_back(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $id = '01ABCDEFGHIJKLMNOPQRSTUVWX';
        $response = $this->withHeaders(['X-Request-ID' => $id])
            ->getJson('/api/admin/v1/default/health');

        $response->assertHeader('X-Request-ID', $id);
        $response->assertJsonPath('request_id', $id);
    }
}
