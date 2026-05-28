<?php

namespace Tests\Feature\Filament;

use App\Filament\Pages\SystemStatus;
use Tests\TestCase;

class SystemStatusPageTest extends TestCase
{
    public function test_super_admin_can_access_page(): void
    {
        $this->actingAs($this->superAdmin);

        $this->assertTrue(SystemStatus::canAccess());
    }

    public function test_member_cannot_access_page(): void
    {
        $member = $this->makeUser('member@test', 'member');
        $this->actingAs($member);

        $this->assertFalse(SystemStatus::canAccess());
    }

    public function test_navigation_visibility_follows_permission(): void
    {
        $member = $this->makeUser('member@test', 'member');
        $this->actingAs($member);

        $this->assertFalse(SystemStatus::shouldRegisterNavigation());

        $this->actingAs($this->superAdmin);

        $this->assertTrue(SystemStatus::shouldRegisterNavigation());
    }
}
