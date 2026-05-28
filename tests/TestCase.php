<?php

namespace Tests;

use App\Models\Brand;
use App\Models\User;
use Database\Seeders\CountriesSeeder;
use Database\Seeders\DefaultBrandSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected Brand $brand;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DefaultBrandSeeder::class);
        $this->seed(CountriesSeeder::class);

        $this->brand = Brand::query()->where('slug', 'default')->firstOrFail();
        $this->superAdmin = User::query()->where('email', 'admin@example.test')->firstOrFail();

        app(PermissionRegistrar::class)->setPermissionsTeamId($this->brand->getKey());
    }

    protected function withTenant(): void
    {
        Filament::setTenant($this->brand);
    }

    protected function makeUser(string $email, ?string $role = null): User
    {
        $user = User::create([
            'name' => 'Test '.$email,
            'email' => $email,
            'password' => Hash::make('password'),
            'locale' => 'en',
        ]);

        $user->brands()->syncWithoutDetaching([$this->brand->getKey()]);

        if ($role !== null) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($this->brand->getKey());
            $user->assignRole($role);
        }

        return $user->fresh();
    }
}
