<?php

namespace Tests\Feature\Clients;

use App\Actions\Leads\ConvertLeadToClientAction;
use App\Models\Lead;
use App\Models\SystemEvent;
use Tests\TestCase;

class ConvertLeadToClientTest extends TestCase
{
    public function test_converts_with_address_and_locale_propagation(): void
    {
        $lead = Lead::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'Alice',
            'last_name' => 'Trader',
            'email' => 'alice@test.test',
            'country_code' => 'GB',
            'address_line_1' => '1 Main St',
            'city' => 'Reading',
            'postal_code' => 'RG1 1AA',
        ]);

        $client = app(ConvertLeadToClientAction::class)->execute($lead);

        $this->assertSame('Alice', $client->first_name);
        $this->assertSame('alice@test.test', $client->email);
        $this->assertSame('GB', $client->country_code);
        $this->assertSame('1 Main St', $client->address_line_1);
        $this->assertSame($this->brand->default_locale, $client->locale);
        $this->assertSame($lead->getKey(), $client->lead_id);

        $this->assertTrue(SystemEvent::query()
            ->where('event_code', 'client.created_from_lead')
            ->where('subject_id', $client->getKey())
            ->exists());
    }

    public function test_conversion_is_idempotent(): void
    {
        $lead = Lead::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'Bob',
            'last_name' => 'Trader',
            'email' => 'bob@test.test',
        ]);

        $action = app(ConvertLeadToClientAction::class);

        $first = $action->execute($lead);
        $second = $action->execute($lead);

        $this->assertSame($first->getKey(), $second->getKey());
    }

    public function test_lead_status_set_to_converted(): void
    {
        $lead = Lead::create([
            'brand_id' => $this->brand->getKey(),
            'email' => 'c@test.test',
        ]);

        app(ConvertLeadToClientAction::class)->execute($lead);

        $this->assertSame('converted', $lead->fresh()->status);
    }
}
