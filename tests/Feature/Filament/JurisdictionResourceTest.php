<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Jurisdictions\JurisdictionResource;
use App\Models\Jurisdiction;
use App\Services\JurisdictionResolver;
use Tests\TestCase;

class JurisdictionResourceTest extends TestCase
{
    public function test_default_brand_has_four_jurisdictions(): void
    {
        $count = Jurisdiction::query()
            ->where('brand_id', $this->brand->getKey())
            ->count();

        $this->assertSame(4, $count);
    }

    public function test_jurisdiction_uses_brand_as_tenant_owner(): void
    {
        $reflection = new \ReflectionProperty(JurisdictionResource::class, 'tenantOwnershipRelationshipName');
        $reflection->setAccessible(true);
        $this->assertSame('brand', $reflection->getValue());
    }

    public function test_resolver_returns_null_for_unmapped_country(): void
    {
        $resolver = app(JurisdictionResolver::class);

        $this->assertNull($resolver->resolve('GR', $this->brand));
    }

    public function test_resolver_returns_jurisdiction_after_mapping(): void
    {
        $eu = Jurisdiction::query()
            ->where('brand_id', $this->brand->getKey())
            ->where('code', 'EU')
            ->firstOrFail();

        \App\Models\CountryJurisdiction::query()
            ->updateOrCreate(
                ['brand_id' => $this->brand->getKey(), 'country_code' => 'GR'],
                ['jurisdiction_id' => $eu->getKey()],
            );

        cache()->forget("jurisdiction:{$this->brand->getKey()}:GR");

        $resolver = app(JurisdictionResolver::class);
        $resolved = $resolver->resolve('GR', $this->brand);

        $this->assertNotNull($resolved);
        $this->assertSame('EU', $resolved->code);
    }
}
