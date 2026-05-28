<?php

namespace App\Filament\Resources\Forms\Schemas;

use App\Filament\Forms\Components\RuleBuilder;
use App\Models\Client;
use App\Models\Form as FormModel;
use App\Services\Forms\MappableFieldResolver;
use Closure;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class FormSchema
{
    private const TEXT_LIKE = ['text', 'textarea', 'email', 'phone', 'url'];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('form_builder')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Definition')->schema(self::definitionTab()),
                        Tab::make('Fields')->schema([self::fieldsRepeater()]),
                        Tab::make('Structure')->schema([self::structureRepeater()]),
                        Tab::make('Preview')->schema([self::previewPlaceholder()]),
                    ]),
            ]);
    }

    /** @return array<int, \Filament\Schemas\Components\Component> */
    private static function definitionTab(): array
    {
        return [
            Section::make('Definition')
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->required()
                        ->maxLength(64)
                        ->helperText('Stable machine code, unique per brand (e.g. client_information).')
                        ->disabledOn('edit'),
                    TextInput::make('name.en')
                        ->label('Name (EN)')
                        ->required()
                        ->maxLength(255),
                    Textarea::make('description.en')
                        ->label('Description (EN)')
                        ->rows(2)
                        ->columnSpanFull(),
                    Toggle::make('is_compliance_tagged')
                        ->label('Compliance-tagged')
                        ->helperText('Reviewing submissions requires the high-stakes review permission.'),
                ]),
            Section::make('Visibility & gating')
                ->description('Optional Rule Engine conditions evaluated against the Client.')
                ->schema([
                    RuleBuilder::make('visibility_rules_json')
                        ->label('Visibility')
                        ->helperText('Which clients see this form in their portal. Leave empty to show it to everyone.')
                        ->forSubject(Client::class),
                    RuleBuilder::make('mandatory_rules_json')
                        ->label('Mandatory')
                        ->helperText('Matching clients are blocked from the portal until they submit it. Leave empty for never mandatory.')
                        ->forSubject(Client::class),
                ]),
        ];
    }

    private static function fieldsRepeater(): Repeater
    {
        return Repeater::make('field_definitions_json')
            ->label('')
            ->addActionLabel('Add field')
            ->reorderable()
            ->orderColumn('position')
            ->columns(2)
            ->itemLabel(fn (array $state): ?string => $state['label']['en'] ?? $state['field_code'] ?? 'New field')
            ->schema([
                TextInput::make('field_code')
                    ->required()
                    ->regex('/^[a-z][a-z0-9_]*$/')
                    ->helperText('snake_case')
                    ->live(onBlur: true)
                    ->rule(static::uniqueFieldCodeRule()),
                Select::make('type')
                    ->required()
                    ->options(array_combine(FormModel::FIELD_TYPES, FormModel::FIELD_TYPES))
                    ->default('text')
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('mapping', null)),
                TextInput::make('label.en')
                    ->label('Label (EN)')
                    ->required(),
                TextInput::make('helper_text.en')
                    ->label('Helper text (EN)'),
                Toggle::make('is_required')
                    ->inline(false),
                Select::make('mapping')
                    ->label('Map to Client field')
                    ->searchable()
                    ->helperText('On approval, copy this answer into the Client record.')
                    ->visible(fn (Get $get): bool => $get('type') !== 'file')
                    ->options(fn (Get $get): array => MappableFieldResolver::optionsForClient($get('type'))),

                // --- Options (select / multiselect) ---
                Repeater::make('options')
                    ->label('Options')
                    ->visible(fn (Get $get): bool => in_array($get('type'), ['select', 'multiselect'], true))
                    ->defaultItems(0)
                    ->schema([
                        TextInput::make('value')->required(),
                        TextInput::make('label')->required(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                // --- Type-specific config ---
                TextInput::make('config.placeholder')
                    ->label('Placeholder')
                    ->visible(fn (Get $get): bool => in_array($get('type'), self::TEXT_LIKE, true)),
                TextInput::make('config.rows')
                    ->label('Rows')
                    ->numeric()
                    ->visible(fn (Get $get): bool => $get('type') === 'textarea'),
                TextInput::make('config.step')
                    ->label('Step')
                    ->visible(fn (Get $get): bool => $get('type') === 'number'),
                TagsInput::make('config.allowed_mime_types')
                    ->label('Allowed MIME types')
                    ->placeholder('application/pdf')
                    ->visible(fn (Get $get): bool => $get('type') === 'file'),
                TextInput::make('config.max_size_kb')
                    ->label('Max size (KB)')
                    ->numeric()
                    ->visible(fn (Get $get): bool => $get('type') === 'file'),

                // --- Validation ---
                TextInput::make('validation_rules_json.min')
                    ->label('Min')
                    ->visible(fn (Get $get): bool => in_array($get('type'), ['number', 'date', 'datetime'], true)),
                TextInput::make('validation_rules_json.max')
                    ->label('Max')
                    ->visible(fn (Get $get): bool => in_array($get('type'), ['number', 'date', 'datetime'], true)),
                TextInput::make('validation_rules_json.regex')
                    ->label('Regex')
                    ->visible(fn (Get $get): bool => in_array($get('type'), self::TEXT_LIKE, true))
                    ->columnSpanFull(),

                Section::make('Advanced condition')
                    ->description('Optional Rule Engine expression the answer must satisfy on submit.')
                    ->collapsed()
                    ->columnSpanFull()
                    ->schema([
                        RuleBuilder::make('validation_rules_json.rule_expression')
                            ->label('')
                            ->forSubject(Client::class),
                    ]),
            ]);
    }

    private static function structureRepeater(): Repeater
    {
        return Repeater::make('structure_json.steps')
            ->label('Steps')
            ->addActionLabel('Add step')
            ->helperText('Group fields into sections. Add more than one step to render the form as a wizard.')
            ->reorderable()
            ->collapsible()
            ->defaultItems(0)
            ->itemLabel(fn (array $state): ?string => $state['label'] ?? 'Step')
            ->schema([
                TextInput::make('label')->label('Step label')->required(),
                Repeater::make('sections')
                    ->label('Sections')
                    ->addActionLabel('Add section')
                    ->reorderable()
                    ->defaultItems(0)
                    ->itemLabel(fn (array $state): ?string => $state['label'] ?? 'Section')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('label')->label('Section label')->required(),
                        Select::make('columns')
                            ->options([1 => '1 column', 2 => '2 columns'])
                            ->default(2),
                        Select::make('fields')
                            ->label('Fields')
                            ->multiple()
                            ->options(fn ($livewire): array => self::fieldCodeOptions($livewire))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function previewPlaceholder(): Placeholder
    {
        return Placeholder::make('form_preview')
            ->label('')
            ->columnSpanFull()
            ->content(fn ($livewire) => view('filament.forms.form-preview', [
                'fields' => $livewire->data['field_definitions_json'] ?? [],
                'structure' => $livewire->data['structure_json'] ?? [],
            ]));
    }

    /**
     * Live uniqueness for field_code across sibling repeater items.
     */
    private static function uniqueFieldCodeRule(): Closure
    {
        return fn ($livewire): Closure => function (string $attribute, $value, Closure $fail) use ($livewire): void {
            if (blank($value)) {
                return;
            }

            $count = collect($livewire->data['field_definitions_json'] ?? [])
                ->filter(fn ($field) => ($field['field_code'] ?? null) === $value)
                ->count();

            if ($count > 1) {
                $fail('Field code must be unique within the form.');
            }
        };
    }

    /**
     * @return array<string, string>
     */
    private static function fieldCodeOptions($livewire): array
    {
        return collect($livewire->data['field_definitions_json'] ?? [])
            ->filter(fn ($field) => filled($field['field_code'] ?? null))
            ->mapWithKeys(fn ($field) => [
                $field['field_code'] => ($field['label']['en'] ?? $field['field_code']),
            ])
            ->all();
    }
}
