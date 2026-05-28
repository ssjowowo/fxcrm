<?php

namespace App\Filament\CustomFields;

use App\Models\Brand;
use App\Models\CustomField;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;

class CustomFieldTableColumnBuilder
{
    /** @return array<int, TextColumn> */
    public static function columnsFor(string $modelClass, ?Brand $brand = null): array
    {
        $brand ??= Filament::getTenant() instanceof Brand ? Filament::getTenant() : null;

        return CustomField::query()
            ->where('model_type', $modelClass)
            ->where('is_visible_in_table', true)
            ->where('is_active', true)
            ->whereIn('brand_id', array_filter([$brand?->getKey(), null], fn ($v) => $v !== false))
            ->orderBy('position')
            ->get()
            ->map(fn (CustomField $f) => TextColumn::make("custom_field.{$f->code}")
                ->label($f->label())
                ->state(function (Model $record) use ($f) {
                    if (! method_exists($record, 'customField')) {
                        return null;
                    }

                    $value = $record->customField($f->code);

                    return is_array($value) ? implode(', ', $value) : $value;
                })
                ->toggleable()
                ->wrap())
            ->all();
    }
}
