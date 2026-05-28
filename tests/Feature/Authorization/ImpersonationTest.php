<?php

namespace Tests\Feature\Authorization;

use App\Listeners\RecordImpersonationEnd;
use App\Listeners\RecordImpersonationStart;
use App\Models\ImpersonationLog;
use STS\FilamentImpersonate\Events\EnterImpersonation;
use STS\FilamentImpersonate\Events\LeaveImpersonation;
use Tests\TestCase;

class ImpersonationTest extends TestCase
{
    public function test_super_admin_cannot_be_impersonated(): void
    {
        $this->assertFalse($this->superAdmin->canBeImpersonated());
    }

    public function test_regular_user_can_be_impersonated(): void
    {
        $member = $this->makeUser('member@test', 'member');

        $this->assertTrue($member->canBeImpersonated());
    }

    public function test_user_with_permission_can_impersonate(): void
    {
        $this->assertTrue($this->superAdmin->canImpersonate());
    }

    public function test_user_without_permission_cannot_impersonate(): void
    {
        $member = $this->makeUser('member@test', 'member');

        $this->assertFalse($member->canImpersonate());
    }

    public function test_enter_impersonation_creates_audit_row(): void
    {
        $target = $this->makeUser('target@test', 'member');

        (new RecordImpersonationStart)
            ->handle(new EnterImpersonation($this->superAdmin, $target));

        $this->assertDatabaseHas('impersonation_logs', [
            'impersonator_id' => $this->superAdmin->getKey(),
            'impersonated_id' => $target->getKey(),
            'ended_at' => null,
        ]);
    }

    public function test_leave_impersonation_sets_ended_at(): void
    {
        $target = $this->makeUser('target@test', 'member');

        ImpersonationLog::create([
            'impersonator_id' => $this->superAdmin->getKey(),
            'impersonated_id' => $target->getKey(),
            'brand_id' => $this->brand->getKey(),
            'started_at' => now()->subMinutes(5),
        ]);

        (new RecordImpersonationEnd)
            ->handle(new LeaveImpersonation($this->superAdmin, $target));

        $log = ImpersonationLog::query()
            ->where('impersonator_id', $this->superAdmin->getKey())
            ->where('impersonated_id', $target->getKey())
            ->first();

        $this->assertNotNull($log->ended_at);
    }
}
