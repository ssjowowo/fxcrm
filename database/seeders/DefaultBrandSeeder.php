<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Jurisdiction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class DefaultBrandSeeder extends Seeder
{
    public const JURISDICTIONS = [
        'EU' => 'European Union',
        'UK' => 'United Kingdom',
        'RESTRICTED' => 'Restricted regions',
        'APPROVED' => 'Approved regions',
    ];

    public function run(): void
    {
        Artisan::call('shield:generate', [
            '--all' => true,
            '--option' => 'policies_and_permissions',
            '--panel' => 'admin',
            '--ignore-existing-policies' => true,
            '--no-interaction' => true,
        ]);

        $brand = Brand::firstOrCreate(
            ['slug' => 'default'],
            [
                'name' => 'Default Brand',
                'default_locale' => 'en',
                'enabled_locales_json' => ['en'],
                'is_active' => true,
            ],
        );

        app(RolesAndPermissionsSeeder::class)->seedForBrand($brand);

        foreach (self::JURISDICTIONS as $code => $name) {
            Jurisdiction::query()->updateOrCreate(
                ['brand_id' => $brand->getKey(), 'code' => $code],
                ['display_name' => $name],
            );
        }

        $email = env('SUPER_ADMIN_EMAIL', 'admin@example.test');
        $password = env('SUPER_ADMIN_PASSWORD', 'ChangeMe!ChangeMe1');

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Super Admin',
                'password' => Hash::make($password),
                'locale' => 'en',
            ],
        );

        $user->brands()->syncWithoutDetaching([$brand->getKey()]);

        app(PermissionRegistrar::class)->setPermissionsTeamId($brand->getKey());
        if (! $user->hasRole('super_admin')) {
            $user->assignRole('super_admin');
        }

        $this->command?->info("Super admin email: {$email}");
        $this->command?->info("Super admin password: {$password} (override via SUPER_ADMIN_PASSWORD env)");
    }
}
