<?php

namespace App\Services\Forms;

use App\Filament\Resources\Leads\Schemas\LeadForm;
use App\Models\Form;
use App\Support\CountryAddressFormatService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;

/**
 * Builds Filament form components from a Form's field definitions. This is the
 * single place a field definition array is mapped to a UI component, consumed
 * by the portal renderer and the admin preview. When the form declares a
 * `structure_json`, fields are grouped into sections (and a wizard when more
 * than one step is defined); otherwise a flat field list is returned.
 */
class FormFieldComponentBuilder
{
    /** @return array<int, Component> */
    public static function componentsFor(Form $form): array
    {
        $steps = $form->steps();

        if ($steps === []) {
            return array_map(fn (array $field) => self::componentFor($field), $form->fields());
        }

        return self::structuredComponents($form, $steps);
    }

    /**
     * @param  array<int, array<string, mixed>>  $steps
     * @return array<int, Component>
     */
    private static function structuredComponents(Form $form, array $steps): array
    {
        $byCode = $form->fieldsByCode();
        $placed = [];

        $built = [];
        foreach (array_values($steps) as $index => $step) {
            $sections = [];
            foreach (array_values($step['sections'] ?? []) as $section) {
                $fieldComponents = [];
                foreach ($section['fields'] ?? [] as $fieldCode) {
                    $field = $byCode[$fieldCode] ?? null;
                    if ($field === null) {
                        continue;
                    }
                    $placed[$fieldCode] = true;
                    $fieldComponents[] = self::componentFor($field);
                }

                if ($fieldComponents === []) {
                    continue;
                }

                $sections[] = Section::make($section['label'] ?? 'Section')
                    ->columns(max(1, (int) ($section['columns'] ?? 2)))
                    ->schema($fieldComponents);
            }

            $built[] = [
                'label' => $step['label'] ?? 'Step '.($index + 1),
                'sections' => $sections,
            ];
        }

        // Never silently drop a defined field: append any unplaced ones.
        $unplaced = [];
        foreach ($form->fields() as $field) {
            if (! isset($placed[$field['field_code']])) {
                $unplaced[] = self::componentFor($field);
            }
        }
        if ($unplaced !== [] && $built !== []) {
            $built[count($built) - 1]['sections'][] = Section::make('Other details')
                ->columns(2)
                ->schema($unplaced);
        }

        if (count($built) <= 1) {
            return $built[0]['sections'] ?? [];
        }

        return [
            Wizard::make(array_map(
                fn (array $step) => Step::make($step['label'])->schema($step['sections']),
                $built,
            )),
        ];
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private static function componentFor(array $field): Component
    {
        if (($field['type'] ?? null) === 'address') {
            return self::addressComponent($field);
        }

        $code = $field['field_code'];
        $config = $field['config'] ?? [];
        $rules = $field['validation_rules_json'] ?? [];

        $component = match ($field['type']) {
            'textarea' => Textarea::make($code)
                ->rows((int) ($config['rows'] ?? 3))
                ->placeholder($config['placeholder'] ?? null),
            'number' => TextInput::make($code)->numeric()
                ->minValue($rules['min'] ?? null)
                ->maxValue($rules['max'] ?? null)
                ->step($config['step'] ?? null),
            'email' => TextInput::make($code)->email()->placeholder($config['placeholder'] ?? null),
            'phone' => TextInput::make($code)->tel()->placeholder($config['placeholder'] ?? null),
            'url' => TextInput::make($code)->url()->placeholder($config['placeholder'] ?? null),
            'boolean' => Toggle::make($code),
            'date' => DatePicker::make($code)
                ->minDate($rules['min'] ?? null)
                ->maxDate($rules['max'] ?? null),
            'datetime' => DateTimePicker::make($code)
                ->minDate($rules['min'] ?? null)
                ->maxDate($rules['max'] ?? null),
            'select' => Select::make($code)->options(self::optionsFor($field)),
            'multiselect' => Select::make($code)->multiple()->options(self::optionsFor($field)),
            'file' => self::fileComponent($code, $config),
            default => TextInput::make($code)
                ->maxLength(500)
                ->placeholder($config['placeholder'] ?? null),
        };

        return $component
            ->label($field['label']['en'] ?? $code)
            ->required((bool) ($field['is_required'] ?? false))
            ->helperText($field['helper_text']['en'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function fileComponent(string $code, array $config): Field
    {
        $component = FileUpload::make($code)
            ->disk('local')
            ->directory("form-uploads/{$code}");

        if (! empty($config['allowed_mime_types'])) {
            $component->acceptedFileTypes(array_values((array) $config['allowed_mime_types']));
        }
        if (isset($config['max_size_kb']) && $config['max_size_kb'] !== '') {
            $component->maxSize((int) $config['max_size_kb']);
        }

        return $component;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<string, string>
     */
    private static function optionsFor(array $field): array
    {
        $map = [];
        foreach ($field['options'] ?? [] as $option) {
            if (! isset($option['value']) || $option['value'] === '') {
                continue;
            }
            $map[$option['value']] = $option['label'] ?? $option['value'];
        }

        return $map;
    }

    /**
     * Structured inline address whose answers nest under `data_json[field_code]`,
     * mirroring the LeadForm address grid (country-aware labels).
     *
     * @param  array<string, mixed>  $field
     */
    private static function addressComponent(array $field): Fieldset
    {
        $code = $field['field_code'];
        $required = (bool) ($field['is_required'] ?? false);

        return Fieldset::make($field['label']['en'] ?? $code)
            ->statePath($code)
            ->columns(2)
            ->schema([
                Select::make('country_code')
                    ->label('Country')
                    ->options(LeadForm::countryOptions())
                    ->searchable()
                    ->preload()
                    ->live()
                    ->required($required)
                    ->columnSpanFull(),
                Grid::make(2)
                    ->visible(fn (Get $get): bool => filled($get('country_code')))
                    ->schema([
                        TextInput::make('address_line_1')
                            ->label(fn (Get $get) => self::addressLabel($get('country_code'), 'address_line_1'))
                            ->required(fn (Get $get): bool => $required && CountryAddressFormatService::isFieldRequired($get('country_code'), 'address_line_1')),
                        TextInput::make('address_line_2')
                            ->label(fn (Get $get) => self::addressLabel($get('country_code'), 'address_line_2')),
                        TextInput::make('city')
                            ->label(fn (Get $get) => self::addressLabel($get('country_code'), 'city'))
                            ->required(fn (Get $get): bool => $required && CountryAddressFormatService::isFieldRequired($get('country_code'), 'city')),
                        TextInput::make('state_or_region')
                            ->label(fn (Get $get) => self::addressLabel($get('country_code'), 'state_or_region')),
                        TextInput::make('state_or_region_code')
                            ->label('State/region code'),
                        TextInput::make('postal_code')
                            ->label(fn (Get $get) => self::addressLabel($get('country_code'), 'postal_code'))
                            ->required(fn (Get $get): bool => $required && CountryAddressFormatService::isFieldRequired($get('country_code'), 'postal_code')),
                    ]),
            ]);
    }

    private static function addressLabel(?string $countryCode, string $fieldCode): string
    {
        $profile = CountryAddressFormatService::formatFor($countryCode);
        foreach ($profile['fields'] as $field) {
            if ($field['code'] === $fieldCode) {
                return $field['label'];
            }
        }

        return ucfirst(str_replace('_', ' ', $fieldCode));
    }
}
