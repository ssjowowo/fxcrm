<?php

namespace App\Filament\CustomFields;

use App\Models\Brand;
use App\Models\CustomField;
use App\Services\Layouts\LayoutResolver;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class CustomFieldFormBuilder
{
    /**
     * Return an array of Filament form components for every active custom
     * field on $modelClass for the current (or supplied) brand. Components
     * are name-spaced under `custom_fields.{code}` in form state, so the
     * resource's mutateFormDataBeforeFill/Save handlers can route them to
     * HasCustomFields::setCustomField / getAllCustomFields.
     */
    public static function componentsFor(string $modelClass, ?Brand $brand = null): array
    {
        $brand ??= Filament::getTenant() instanceof Brand ? Filament::getTenant() : null;

        $fields = CustomField::query()
            ->where('model_type', $modelClass)
            ->where('is_active', true)
            ->whereIn('brand_id', array_filter([$brand?->getKey(), null], fn ($v) => $v !== false))
            ->orderBy('position')
            ->get();

        return $fields->map(fn (CustomField $f) => self::componentFor($f))->all();
    }

    public static function section(string $modelClass, ?Brand $brand = null): ?Section
    {
        $components = self::componentsFor($modelClass, $brand);

        if (empty($components)) {
            return null;
        }

        return Section::make('Custom fields')
            ->columnSpanFull()
            ->columns(2)
            ->schema($components);
    }

    /**
     * Return the ordered list of custom field codes placed in the saved
     * form-layout for the given (modelClass, brand). Skips fields that
     * are not active or don't exist in the database.
     *
     * @return array<int, string>
     */
    public static function placedFieldCodes(string $modelClass, ?Brand $brand = null): array
    {
        $brand ??= Filament::getTenant() instanceof Brand ? Filament::getTenant() : null;

        $layout = app(LayoutResolver::class)->resolve($modelClass, 'form', $brand);
        if (! $layout || empty($layout['sections'])) {
            return [];
        }

        $activeCodes = CustomField::query()
            ->where('model_type', $modelClass)
            ->where('is_active', true)
            ->whereIn('brand_id', array_filter([$brand?->getKey(), null], fn ($v) => $v !== false))
            ->pluck('code')
            ->all();

        $placed = [];
        foreach ($layout['sections'] as $sectionDef) {
            foreach ($sectionDef['fields'] ?? [] as $fieldCode) {
                if (in_array($fieldCode, $activeCodes, true)) {
                    $placed[] = $fieldCode;
                }
            }
        }

        return $placed;
    }

    /**
     * Build an array of Section components by consuming the saved layout for
     * (modelClass, 'form'). Only fields explicitly placed in the layout are
     * rendered. Returns an empty array if no layout is saved or it has no
     * sections.
     *
     * @return array<int, Section>
     */
    public static function sectionsFromLayout(string $modelClass, ?Brand $brand = null): array
    {
        $brand ??= Filament::getTenant() instanceof Brand ? Filament::getTenant() : null;

        $layout = app(LayoutResolver::class)->resolve($modelClass, 'form', $brand);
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
                    $components[] = self::componentFor($field);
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

    private static function componentFor(CustomField $field): \Filament\Forms\Components\Field
    {
        $name = "custom_fields.{$field->code}";

        $component = match ($field->type) {
            'text' => TextInput::make($name)->maxLength(500),
            'textarea' => Textarea::make($name)->rows(3),
            'number' => TextInput::make($name)->numeric()
                ->minValue($field->config_json['min'] ?? null)
                ->maxValue($field->config_json['max'] ?? null),
            'email' => TextInput::make($name)->email()->maxLength(255),
            'phone' => TextInput::make($name)->tel()->maxLength(40),
            'url' => TextInput::make($name)->url()->maxLength(2048),
            'select' => Select::make($name)
                ->options(self::optionsFor($field)),
            'multiselect' => Select::make($name)
                ->multiple()
                ->options(self::optionsFor($field)),
            'boolean' => Toggle::make($name),
            'date' => DatePicker::make($name),
            'datetime' => DateTimePicker::make($name),
            'file' => SpatieMediaLibraryFileUpload::make($name)
                ->collection("custom_field.{$field->code}"),
        };

        return $component
            ->label($field->label())
            ->required($field->is_required)
            ->columnSpan($field->column_span);
    }

    private static function optionsFor(CustomField $field): array
    {
        $options = $field->config_json['options'] ?? [];

        $map = [];
        foreach ($options as $opt) {
            if (! isset($opt['value'])) {
                continue;
            }
            $map[$opt['value']] = $opt['label'] ?? $opt['value'];
        }

        return $map;
    }
}
