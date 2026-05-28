<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Document;
use App\Models\FormSubmission;
use App\Models\Lead;
use App\Models\LeadAttribution;
use App\Models\Note;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\DocumentTypesSeeder;
use Database\Seeders\FormsSeeder;
use Database\Seeders\OnboardingFlowsSeeder;
use Database\Seeders\VerificationLevelsSeeder;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    private function seedPrerequisites(): void
    {
        (new DocumentTypesSeeder)->seedForBrand($this->brand);
        (new VerificationLevelsSeeder)->seedForBrand($this->brand);
        (new FormsSeeder)->seedForBrand($this->brand);
        (new OnboardingFlowsSeeder)->seedForBrand($this->brand);
    }

    public function test_generates_leads_clients_and_related_records(): void
    {
        $this->seedPrerequisites();

        (new DemoDataSeeder)->seedForBrand($this->brand);

        $this->assertSame(8, Lead::withoutGlobalScopes()->where('email', 'like', '%@demo.test')->count());
        $this->assertSame(8, LeadAttribution::withoutGlobalScopes()->count());
        $this->assertSame(6, Client::withoutGlobalScopes()->where('email', 'like', '%@demo.test')->count());
        $this->assertGreaterThan(0, Note::withoutGlobalScopes()->count());
        $this->assertSame(6, FormSubmission::withoutGlobalScopes()->count());
        $this->assertSame(12, Document::withoutGlobalScopes()->count());

        // A verified client (client1) should be promoted above unverified.
        $client = Client::withoutGlobalScopes()->where('email', 'client1@demo.test')->first();
        $this->assertSame('full', $client->verificationLevelCode());
    }

    public function test_is_idempotent(): void
    {
        $this->seedPrerequisites();

        (new DemoDataSeeder)->seedForBrand($this->brand);
        (new DemoDataSeeder)->seedForBrand($this->brand);

        $this->assertSame(8, Lead::withoutGlobalScopes()->where('email', 'like', '%@demo.test')->count());
    }
}
