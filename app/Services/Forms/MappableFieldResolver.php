<?php

namespace App\Services\Forms;

use App\Models\Brand;
use App\Models\Client;
use App\Models\CustomField;
use App\RuleEngine\AttributeProviders\Common\ModelFieldProviderFactory;
use Filament\Facades\Filament;
use Illuminate\Support\Str;

/**
 * Resolves the set of Client target fields a form field can be mapped to. Only
 * targets whose value-type matches the form field's type are offered, so a
 * number field never maps onto a text column. Mapping values are encoded as
 * `col:{column}`, `custom:{code}`, or `address` and consumed on approval by
 * ApplyApprovedFormMappings.
 */
class MappableFieldResolver
{
    /**
     * Columns that must never be a mapping target. The inline-address columns
     * are excluded because the whole address group maps via the `address` target.
     *
     * @var array<int, string>
     */
    private const EXCLUDED_COLUMNS = [
        'brand_id', 'lead_id', 'assigned_user_id', 'password', 'two_factor_enabled',
        'address_verification_status', 'address_line_1', 'address_line_2', 'city',
        'state_or_region', 'state_or_region_code', 'postal_code', 'country_code', 'subdivision_code',
    ];

    /**
     * Grouped Select options for mapping a form field of the given type onto the
     * Client. Returns `[]` when the form field type is not mappable (file).
     *
     * @return array<string, array<string, string>>
     */
    public static function optionsForClient(?string $formFieldType = null): array
    {
        $valueType = self::valueTypeForFormType($formFieldType);

        if ($valueType === null) {
            return [];
        }

        if ($valueType === 'address') {
            return ['Address' => ['address' => 'Full address']];
        }

        $groups = [];

        $standard = self::standardFields($valueType);
        if ($standard !== []) {
            $groups['Standard fields'] = $standard;
        }

        $custom = self::customFields($valueType);
        if ($custom !== []) {
            $groups['Custom fields'] = $custom;
        }

        return $groups;
    }

    /**
     * @return array<string, string>
     */
    private static function standardFields(string $valueType): array
    {
        $options = [];

        foreach ((new Client)->getFillable() as $column) {
            if (in_array($column, self::EXCLUDED_COLUMNS, true)) {
                continue;
            }
            if (ModelFieldProviderFactory::valueTypeFor(Client::class, $column) !== $valueType) {
                continue;
            }

            $options["col:{$column}"] = Str::headline(str_replace('_', ' ', $column));
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    private static function customFields(string $valueType): array
    {
        $brand = Filament::getTenant() instanceof Brand ? Filament::getTenant() : null;

        $fields = CustomField::query()
            ->where('model_type', Client::class)
            ->where('is_active', true)
            ->whereIn('brand_id', array_filter([$brand?->getKey(), null], fn ($v) => $v !== false))
            ->orderBy('position')
            ->get();

        $options = [];
        foreach ($fields as $field) {
            if (self::valueTypeForCustomType($field->type) !== $valueType) {
                continue;
            }

            $options["custom:{$field->code}"] = $field->label();
        }

        return $options;
    }

    private static function valueTypeForFormType(?string $type): ?string
    {
        return match ($type) {
            'text', 'textarea', 'email', 'phone', 'url', 'select' => 'string',
            'number' => 'number',
            'boolean' => 'boolean',
            'date', 'datetime' => 'date',
            'multiselect' => 'array',
            'address' => 'address',
            default => null,
        };
    }

    private static function valueTypeForCustomType(string $type): ?string
    {
        return match ($type) {
            'text', 'textarea', 'email', 'phone', 'url', 'select' => 'string',
            'number' => 'number',
            'boolean' => 'boolean',
            'date', 'datetime' => 'date',
            'multiselect' => 'array',
            default => null,
        };
    }
}
