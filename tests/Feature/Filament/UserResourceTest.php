<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Users\UserResource;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    public function test_user_resource_is_not_tenant_scoped(): void
    {
        $this->assertFalse(UserResource::isScopedToTenant());
    }

    public function test_user_belongs_to_brand(): void
    {
        $member = $this->makeUser('member@test', 'member');

        $this->assertTrue($member->brands()->where('brands.id', $this->brand->getKey())->exists());
    }

    public function test_user_can_access_admin_panel(): void
    {
        $member = $this->makeUser('member@test', 'member');

        $panel = filament()->getPanel('admin');

        $this->assertTrue($member->canAccessPanel($panel));
    }

    public function test_user_returns_tenants(): void
    {
        $member = $this->makeUser('member@test', 'member');
        $panel = filament()->getPanel('admin');

        $tenants = $member->getTenants($panel);

        $this->assertCount(1, $tenants);
        $this->assertSame($this->brand->getKey(), $tenants->first()->getKey());
    }
}
