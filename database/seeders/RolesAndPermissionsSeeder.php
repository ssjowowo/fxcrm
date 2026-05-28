<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public const CUSTOM_PERMISSIONS = [
        'brand.switch',
        'user.impersonate',
        'team.manage_members',
        'country_mapping.manage',
        'system_status.view',
        'custom_field.manage',
        'model_layout.publish',
        'rule_engine.test',
        // M2 — Forms + Onboarding
        'form.publish',
        'form_submission.review',
        'form_submission.review_high_stakes',
        'onboarding_flow.publish',
        'onboarding_progress.override',
        // M2 — Documents + KYC
        'document.review',
        'document.force_delete',
        'kyc_config.edit_credentials',
        'verification_level.override',
        'screening_match.review',
        'screening_match.clear_high_confidence',
    ];

    public const ROLES = ['super_admin', 'brand_admin', 'team_manager', 'member', 'compliance_officer'];

    public function run(): void
    {
        Artisan::call('shield:generate', [
            '--all' => true,
            '--option' => 'policies_and_permissions',
            '--panel' => 'admin',
            '--ignore-existing-policies' => true,
            '--no-interaction' => true,
        ]);

        Brand::query()->each(fn (Brand $brand) => $this->seedForBrand($brand));
    }

    public function seedForBrand(Brand $brand): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($brand->getKey());

        foreach (self::CUSTOM_PERMISSIONS as $name) {
            Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $registrar->forgetCachedPermissions();

        $allPermissions = Permission::query()->pluck('name')->all();

        foreach (self::ROLES as $roleName) {
            $role = Role::firstOrCreate(
                ['name' => $roleName, 'guard_name' => 'web', 'brand_id' => $brand->getKey()],
            );

            $role->syncPermissions(match ($roleName) {
                'super_admin' => $allPermissions,
                'brand_admin' => array_values(array_diff($allPermissions, ['system_status.view', 'rule_engine.test'])),
                'team_manager' => $this->teamManagerPermissions($allPermissions),
                'member' => $this->memberPermissions($allPermissions),
                'compliance_officer' => $this->complianceOfficerPermissions($allPermissions),
            });
        }
    }

    private function teamManagerPermissions(array $all): array
    {
        return array_values(array_filter($all, fn (string $p) => str_starts_with($p, 'view_team')
            || str_starts_with($p, 'view_any_team')
            || str_starts_with($p, 'create_team')
            || str_starts_with($p, 'update_team')
            || str_starts_with($p, 'view_user')
            || str_starts_with($p, 'view_any_user')
            || str_starts_with($p, 'update_user')
            || $p === 'team.manage_members'));
    }

    private function memberPermissions(array $all): array
    {
        return array_values(array_filter($all, fn (string $p) => str_starts_with($p, 'view_any_')
            || str_starts_with($p, 'view_')));
    }

    private function complianceOfficerPermissions(array $all): array
    {
        $compliance = [
            'document.review',
            'document.force_delete',
            'kyc_config.edit_credentials',
            'verification_level.override',
            'screening_match.review',
            'screening_match.clear_high_confidence',
            'form_submission.review',
            'form_submission.review_high_stakes',
        ];

        return array_values(array_filter($all, fn (string $p) => str_starts_with($p, 'view_any_')
            || str_starts_with($p, 'view_')
            || str_contains($p, 'document')
            || str_contains($p, 'screening')
            || str_contains($p, 'kyc')
            || str_contains($p, 'verification')
            || in_array($p, $compliance, true)));
    }
}
