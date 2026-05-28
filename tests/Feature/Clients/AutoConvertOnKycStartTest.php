<?php

namespace Tests\Feature\Clients;

use App\Events\Kyc\KycSubmissionStarting;
use App\Models\Client;
use App\Models\Lead;
use Tests\TestCase;

class AutoConvertOnKycStartTest extends TestCase
{
    public function test_dispatching_event_with_lead_creates_client(): void
    {
        $lead = Lead::create([
            'brand_id' => $this->brand->getKey(),
            'email' => 'kyc@test.test',
            'first_name' => 'KY',
            'last_name' => 'Test',
        ]);

        $this->assertSame(0, Client::query()->where('lead_id', $lead->getKey())->count());

        KycSubmissionStarting::dispatch($lead, 'sumsub');

        $this->assertSame(1, Client::query()->where('lead_id', $lead->getKey())->count());
    }

    public function test_dispatching_with_existing_client_is_noop(): void
    {
        $lead = Lead::create([
            'brand_id' => $this->brand->getKey(),
            'email' => 'existing@test.test',
        ]);

        $client = Client::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'A',
            'last_name' => 'B',
            'email' => 'existing@test.test',
            'password' => bcrypt('x'),
            'locale' => 'en',
        ]);

        KycSubmissionStarting::dispatch($client, 'sumsub');

        // Client model triggers no further conversion (listener only acts on Lead).
        $this->assertSame(1, Client::query()->count());
    }
}
