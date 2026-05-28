<?php

namespace Tests\Feature\Filament;

use App\Domain\RuleEngine\RuleEvaluator;
use App\Domain\RuleEngine\Subjects\ClientRuleSubject;
use App\Domain\RuleEngine\Subjects\LeadRuleSubject;
use App\Filament\Resources\Clients\Pages\EditClient;
use App\Filament\Resources\Leads\Pages\CreateLead;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Team;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

class ClientLeadTeamAssignmentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);

        $this->seed(\Database\Seeders\LanguagesSeeder::class);
    }

    public function test_lead_can_be_assigned_a_team_on_create(): void
    {
        $team = Team::create(['brand_id' => $this->brand->getKey(), 'name' => 'Acquisition', 'is_active' => true]);

        Livewire::test(CreateLead::class)
            ->fillForm([
                'email' => 'teamlead@test.test',
                'team_id' => $team->getKey(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $lead = Lead::query()->where('email', 'teamlead@test.test')->firstOrFail();
        $this->assertSame($team->getKey(), $lead->team_id);
        $this->assertSame('Acquisition', $lead->team->name);
    }

    public function test_client_can_be_assigned_a_team_on_edit(): void
    {
        $team = Team::create(['brand_id' => $this->brand->getKey(), 'name' => 'Retention', 'is_active' => true]);
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey()]);

        Livewire::test(EditClient::class, ['record' => $client->getKey()])
            ->fillForm(['team_id' => $team->getKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($team->getKey(), $client->fresh()->team_id);
    }

    public function test_team_rule_attribute_resolves_for_client_and_lead(): void
    {
        $team = Team::create(['brand_id' => $this->brand->getKey(), 'name' => 'VIP Desk', 'is_active' => true]);
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey(), 'team_id' => $team->getKey()]);
        $lead = Lead::create(['brand_id' => $this->brand->getKey(), 'email' => 'rt@test.test', 'team_id' => $team->getKey()]);

        $evaluator = app(RuleEvaluator::class);

        $rule = ['attribute' => 'client.team', 'operator' => 'equals', 'value' => 'VIP Desk'];
        $this->assertTrue($evaluator->evaluate($rule, new ClientRuleSubject($client)));

        $leadRule = ['attribute' => 'lead.team', 'operator' => 'equals', 'value' => 'VIP Desk'];
        $this->assertTrue($evaluator->evaluate($leadRule, new LeadRuleSubject($lead)));
    }

    public function test_team_filter_scopes_clients_table(): void
    {
        $teamA = Team::create(['brand_id' => $this->brand->getKey(), 'name' => 'A', 'is_active' => true]);
        $teamB = Team::create(['brand_id' => $this->brand->getKey(), 'name' => 'B', 'is_active' => true]);
        $inA = Client::factory()->create(['brand_id' => $this->brand->getKey(), 'team_id' => $teamA->getKey()]);
        $inB = Client::factory()->create(['brand_id' => $this->brand->getKey(), 'team_id' => $teamB->getKey()]);

        Livewire::test(\App\Filament\Resources\Clients\Pages\ListClients::class)
            ->filterTable('team', $teamA->getKey())
            ->assertCanSeeTableRecords([$inA])
            ->assertCanNotSeeTableRecords([$inB]);
    }
}
