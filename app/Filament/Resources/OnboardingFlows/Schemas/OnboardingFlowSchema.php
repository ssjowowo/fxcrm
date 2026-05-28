<?php

namespace App\Filament\Resources\OnboardingFlows\Schemas;

use App\Filament\Forms\Components\RuleBuilder;
use App\Models\Client;
use App\Models\Form;
use App\Models\OnboardingFlow;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class OnboardingFlowSchema
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Definition')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')->required()->maxLength(64)->disabledOn('edit'),
                        TextInput::make('name.en')->label('Name (EN)')->required(),
                        Textarea::make('description.en')->label('Description (EN)')->rows(2)->columnSpanFull(),
                        TextInput::make('priority')->numeric()->default(0)
                            ->helperText('Higher priority flows are evaluated first when multiple match.'),
                        Toggle::make('is_active')->default(true),
                    ]),

                Section::make('Entry rules')
                    ->description('Which clients enter this flow. Leave empty to match everyone.')
                    ->schema([
                        RuleBuilder::make('entry_rules_json')->forSubject(Client::class),
                    ]),

                Section::make('Steps')
                    ->schema([
                        Repeater::make('steps_json')
                            ->label('')
                            ->addActionLabel('Add step')
                            ->reorderable()
                            ->columns(2)
                            ->itemLabel(fn (array $state): ?string => $state['step_code'] ?? 'New step')
                            ->schema([
                                TextInput::make('step_code')->required()->regex('/^[a-z][a-z0-9_]*$/'),
                                Select::make('step_type')
                                    ->required()
                                    ->live()
                                    ->options(array_combine(OnboardingFlow::STEP_TYPES, OnboardingFlow::STEP_TYPES)),
                                Select::make('step_config_json.form_code')
                                    ->label('Form')
                                    ->options(fn () => Form::query()->where('status', 'published')->pluck('code', 'code'))
                                    ->visible(fn (Get $get) => $get('step_type') === 'form_submission')
                                    ->columnSpanFull(),
                                KeyValue::make('step_config_json')
                                    ->label('Step config')
                                    ->visible(fn (Get $get) => ! in_array($get('step_type'), ['form_submission'], true))
                                    ->columnSpanFull(),
                                Toggle::make('is_required')->default(true),
                            ]),
                    ]),
            ]);
    }
}
