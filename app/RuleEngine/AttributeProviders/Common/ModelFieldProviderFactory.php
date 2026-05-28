<?php

namespace App\RuleEngine\AttributeProviders\Common;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ModelFieldProviderFactory
{
    private const EXCLUDED_COLUMNS = [
        'id',
        'password',
        'remember_token',
        'password_reset_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
        'deleted_at',
    ];

    private const EXCLUDED_SUFFIXES = ['_hash', '_secret', '_json'];

    /**
     * Build one ModelFieldProvider per safe column on the model's table.
     *
     * @return array<int, ModelFieldProvider>
     */
    public static function providersFor(string $modelClass, string $keyPrefix): array
    {
        if (! is_subclass_of($modelClass, Model::class)) {
            return [];
        }

        /** @var Model $instance */
        $instance = new $modelClass;
        $table = $instance->getTable();
        $casts = $instance->getCasts();

        if (! Schema::hasTable($table)) {
            return [];
        }

        $providers = [];

        foreach (Schema::getColumnListing($table) as $column) {
            if (in_array($column, self::EXCLUDED_COLUMNS, true)) {
                continue;
            }
            foreach (self::EXCLUDED_SUFFIXES as $suffix) {
                if (str_ends_with($column, $suffix)) {
                    continue 2;
                }
            }

            $columnType = Schema::getColumnType($table, $column);

            // Skip JSON/blob/binary columns — not useful as rule attributes.
            $lower = strtolower($columnType);
            if (str_contains($lower, 'json') || str_contains($lower, 'blob') || str_contains($lower, 'binary')) {
                continue;
            }

            $cast = $casts[$column] ?? null;

            // Eloquent casts win over DB column type — they encode the
            // application's semantic intent (e.g. tinyint(1) → bool).
            $valueType = match (true) {
                in_array($cast, ['bool', 'boolean'], true) => 'boolean',
                in_array($cast, ['int', 'integer', 'float', 'double', 'decimal', 'real'], true) => 'number',
                in_array($cast, ['date', 'datetime', 'immutable_date', 'immutable_datetime', 'timestamp'], true) => 'date',
                in_array($cast, ['array', 'collection', 'json', 'object'], true) => 'array',
                in_array($cast, ['string'], true) => 'string',
                default => self::mapColumnTypeToValueType($columnType),
            };

            // Casts table 'array' here means we should skip — JSON storage.
            if ($valueType === 'array') {
                continue;
            }

            $providers[] = new ModelFieldProvider($modelClass, $column, $keyPrefix, $valueType);
        }

        return $providers;
    }

    /**
     * Resolve the semantic value-type for a single column, or null when the
     * column is excluded / JSON-stored (not a mappable scalar). Shares the
     * exclusion + cast-priority logic used by providersFor().
     */
    public static function valueTypeFor(string $modelClass, string $column): ?string
    {
        if (! is_subclass_of($modelClass, Model::class)) {
            return null;
        }

        if (in_array($column, self::EXCLUDED_COLUMNS, true)) {
            return null;
        }
        foreach (self::EXCLUDED_SUFFIXES as $suffix) {
            if (str_ends_with($column, $suffix)) {
                return null;
            }
        }

        /** @var Model $instance */
        $instance = new $modelClass;
        $table = $instance->getTable();

        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return null;
        }

        $columnType = Schema::getColumnType($table, $column);
        $lower = strtolower($columnType);
        if (str_contains($lower, 'json') || str_contains($lower, 'blob') || str_contains($lower, 'binary')) {
            return null;
        }

        $cast = $instance->getCasts()[$column] ?? null;

        $valueType = match (true) {
            in_array($cast, ['bool', 'boolean'], true) => 'boolean',
            in_array($cast, ['int', 'integer', 'float', 'double', 'decimal', 'real'], true) => 'number',
            in_array($cast, ['date', 'datetime', 'immutable_date', 'immutable_datetime', 'timestamp'], true) => 'date',
            in_array($cast, ['array', 'collection', 'json', 'object'], true) => 'array',
            in_array($cast, ['string'], true) => 'string',
            default => self::mapColumnTypeToValueType($columnType),
        };

        return $valueType === 'array' ? null : $valueType;
    }

    private static function mapColumnTypeToValueType(string $columnType): string
    {
        $type = strtolower($columnType);

        return match (true) {
            str_contains($type, 'bool'), str_contains($type, 'tinyint(1)') => 'boolean',
            str_contains($type, 'int'), str_contains($type, 'decimal'),
            str_contains($type, 'float'), str_contains($type, 'double'),
            str_contains($type, 'numeric'), str_contains($type, 'real') => 'number',
            str_contains($type, 'date'), str_contains($type, 'time') => 'date',
            str_contains($type, 'json'), str_contains($type, 'array') => 'array',
            default => 'string',
        };
    }
}
