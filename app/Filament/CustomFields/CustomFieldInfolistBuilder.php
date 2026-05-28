<?php

namespace App\Filament\CustomFields;

use App\Models\Brand;
use App\Models\CustomField;
use App\Services\Layouts\LayoutResolver;
use Filament\Facades\Filament;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;

class CustomFieldInfolistBuilder
{
    /**
     * Build infolist Sections for the saved layout for (modelClass, 'infolist').
     * Returns empty array when no layout is saved.
     *
     * @return array<int, Section>
     */
    public static function sectionsFromLayout(string $modelClass, ?Brand $brand = null): array
    {
        $brand ??= Filament::getTenant() instanceof Brand ? Filament::getTenant() : null;

        $layout = app(LayoutResolver::class)->resolve($modelClass, 'infolist', $brand);
        if (! $layout || empty($layout['sections'])) {
            return [];
        }

        $fieldsByCode = CustomField::query()
            ->where('model_type', $modelClass)
            ->where('is_active', true)
            ->whereIn('brand_id', array_filter([$brand?->getKey(), null], fn ($v) => $v !== false))
            ->get()
            ->keyBy('code');

        $sections = [];
        foreach ($layout['sections'] as $sectionDef) {
            $label = $sectionDef['label_translatable_json'][app()->getLocale()]
                ?? $sectionDef['label_translatable_json']['en']
                ?? ($sectionDef['code'] ?? 'Section');

            $components = [];
            foreach ($sectionDef['fields'] ?? [] as $fieldCode) {
                $field = $fieldsByCode->get($fieldCode);
                if ($field) {
                    $components[] = self::entryFor($field);
                }
            }

            if (empty($components)) {
                continue;
            }

            $sections[] = Section::make($label)
                ->columnSpanFull()
                ->columns(max(1, (int) ($sectionDef['columns'] ?? 2)))
                ->schema($components);
        }

        return $sections;
    }

    private static function entryFor(CustomField $field): \Filament\Infolists\Components\Entry
    {
        $key = "custom.{$field->code}";

        $entry = match ($field->type) {
            'boolean' => IconEntry::make($key)->boolean(),
            'date' => TextEntry::make($key)->date(),
            'datetime' => TextEntry::make($key)->dateTime(),
            default => TextEntry::make($key),
        };

        return $entry
            ->label($field->label())
            ->placeholder('—')
            ->columnSpan(max(1, (int) ($field->column_span ?? 1)))
            ->state(function (Model $record) use ($field) {
                if (! method_exists($record, 'customField')) {
                    return null;
                }
                $value = $record->customField($field->code);

                return is_array($value) ? json_encode($value) : $value;
            });
    }
}
