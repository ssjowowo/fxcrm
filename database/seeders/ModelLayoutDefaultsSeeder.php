<?php

namespace Database\Seeders;

use App\Filament\Resources\CustomFields\CustomFieldResource;
use App\Models\ModelLayout;
use Illuminate\Database\Seeder;

class ModelLayoutDefaultsSeeder extends Seeder
{
    /**
     * Seeds one is_default = true layout per (model_type × context) with
     * brand_id = null (global) and role = null (applies to all roles).
     *
     * Brand admins can clone these via the Layout Builder; the resource
     * code falls back to this default when no brand-specific override exists.
     */
    public function run(): void
    {
        $models = CustomFieldResource::supportedModels();
        $contexts = ModelLayout::CONTEXTS;

        foreach (array_keys($models) as $modelType) {
            foreach ($contexts as $context) {
                ModelLayout::query()->updateOrCreate(
                    [
                        'brand_id' => null,
                        'model_type' => $modelType,
                        'context' => $context,
                        'role' => null,
                    ],
                    [
                        'schema_json' => [
                            'sections' => [
                                [
                                    'code' => 'default',
                                    'label_translatable_json' => ['en' => 'Default'],
                                    'columns' => 2,
                                    'fields' => [],
                                ],
                            ],
                        ],
                        'is_default' => true,
                    ],
                );
            }
        }
    }
}
