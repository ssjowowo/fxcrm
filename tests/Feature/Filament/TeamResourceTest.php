<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Teams\TeamResource;
use App\Models\Team;
use Tests\TestCase;

class TeamResourceTest extends TestCase
{
    public function test_team_resource_uses_brand_as_tenant_owner(): void
    {
        $reflection = new \ReflectionProperty(TeamResource::class, 'tenantOwnershipRelationshipName');
        $reflection->setAccessible(true);
        $this->assertSame('brand', $reflection->getValue());
    }

    public function test_creating_team_via_model_persists_with_brand_id(): void
    {
        $team = Team::create([
            'brand_id' => $this->brand->getKey(),
            'name' => 'Operations',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('teams', [
            'id' => $team->id,
            'brand_id' => $this->brand->getKey(),
            'name' => 'Operations',
        ]);
    }
}
