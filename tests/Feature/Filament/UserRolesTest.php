<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Models\Role;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserRolesTest extends TestCase
{
    private Role $agentRole;

    private Role $managerRole;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->brand->getKey());

        $this->agentRole = Role::create(['name' => 'support_agent', 'guard_name' => 'web', 'brand_id' => $this->brand->getKey()]);
        $this->managerRole = Role::create(['name' => 'support_manager', 'guard_name' => 'web', 'brand_id' => $this->brand->getKey()]);
    }

    public function test_roles_can_be_assigned_when_creating_a_user(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Roley McRole',
                'email' => 'roley@test.test',
                'password' => 'change-me-12345',
                'locale' => 'en',
                'roles' => [$this->agentRole->getKey()],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'roley@test.test')->firstOrFail();
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->brand->getKey());

        $this->assertTrue($user->hasRole('support_agent'));
    }

    public function test_roles_can_be_changed_when_editing_a_user(): void
    {
        $user = $this->makeUser('editme@test.test');
        $user->assignRole($this->agentRole);

        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm(['roles' => [$this->managerRole->getKey()]])
            ->call('save')
            ->assertHasNoFormErrors();

        app(PermissionRegistrar::class)->setPermissionsTeamId($this->brand->getKey());
        $fresh = $user->fresh();

        $this->assertTrue($fresh->hasRole('support_manager'));
        $this->assertFalse($fresh->hasRole('support_agent'));
    }

    public function test_view_page_shows_assigned_roles(): void
    {
        $user = $this->makeUser('viewme@test.test');
        $user->assignRole($this->managerRole);

        Livewire::test(ViewUser::class, ['record' => $user->getKey()])
            ->assertSuccessful()
            ->assertSee('support_manager');
    }
}
