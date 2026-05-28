<?php

namespace App\Services\Layouts;

use App\Models\Brand;
use App\Models\ModelLayout;
use Filament\Facades\Filament;

class LayoutResolver
{
    /**
     * Resolve the most-specific layout for the given (model, context). Lookup
     * order from most-specific to least:
     *   1. brand + role
     *   2. brand + null role
     *   3. null brand + role
     *   4. null brand + null role (global default)
     *
     * @return array{sections: array<int, array{code: string, label_translatable_json: array<string, string>, columns: int, fields: array<int, string>}>}|null
     */
    public function resolve(string $modelType, string $context, ?Brand $brand = null, ?string $role = null): ?array
    {
        $brand ??= Filament::getTenant() instanceof Brand ? Filament::getTenant() : null;
        $role ??= auth()->user()?->getRoleNames()->first();

        $candidates = [];
        $brandId = $brand?->getKey();

        if ($brandId !== null && $role !== null) {
            $candidates[] = [$brandId, $role];
        }
        if ($brandId !== null) {
            $candidates[] = [$brandId, null];
        }
        if ($role !== null) {
            $candidates[] = [null, $role];
        }
        $candidates[] = [null, null];

        foreach ($candidates as [$candidateBrandId, $candidateRole]) {
            $layout = ModelLayout::query()
                ->where('model_type', $modelType)
                ->where('context', $context)
                ->when(
                    $candidateBrandId === null,
                    fn ($q) => $q->whereNull('brand_id'),
                    fn ($q) => $q->where('brand_id', $candidateBrandId),
                )
                ->when(
                    $candidateRole === null,
                    fn ($q) => $q->whereNull('role'),
                    fn ($q) => $q->where('role', $candidateRole),
                )
                ->first();

            if ($layout) {
                return is_array($layout->schema_json) ? $layout->schema_json : null;
            }
        }

        return null;
    }
}
