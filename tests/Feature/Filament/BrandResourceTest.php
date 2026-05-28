<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Brands\BrandResource;
use App\Models\Brand;
use Tests\TestCase;

class BrandResourceTest extends TestCase
{
    public function test_brand_resource_is_not_tenant_scoped(): void
    {
        $this->assertFalse(BrandResource::isScopedToTenant());
    }

    public function test_brand_resource_model_is_brand(): void
    {
        $this->assertSame(Brand::class, BrandResource::getModel());
    }

    public function test_super_admin_can_create_brand_via_model(): void
    {
        $this->actingAs($this->superAdmin);

        $brand = Brand::create([
            'slug' => 'second',
            'name' => 'Second Brand',
            'default_locale' => 'en',
            'enabled_locales_json' => ['en'],
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('brands', ['id' => $brand->id, 'slug' => 'second']);
    }
}
