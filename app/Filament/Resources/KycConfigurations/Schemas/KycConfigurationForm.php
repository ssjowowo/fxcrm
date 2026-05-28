<?php

namespace App\Filament\Resources\KycConfigurations\Schemas;

use App\Domain\Kyc\KycProviderRegistry;
use App\Filament\Forms\Components\RuleBuilder;
use App\Models\Client;
use Closure;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class KycConfigurationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Provider')
                    ->columns(2)
                    ->schema([
                        Select::make('brand_id')
                            ->relationship('brand', 'name')
                            ->required(),
                        Select::make('provider_code')
                            ->label('Provider')
                            ->options(fn (): array => collect(app(KycProviderRegistry::class)->registeredCodes())
                                ->mapWithKeys(fn (string $code): array => [$code => match ($code) {
                                    'sumsub' => 'Sumsub',
                                    'null' => 'None (placeholder)',
                                    default => Str::headline($code),
                                }])
                                ->all())
                            ->default('sumsub')
                            ->required(),
                        Select::make('mode')
                            ->options([
                                'sandbox' => 'Sandbox',
                                'live' => 'Live',
                            ])
                            ->default('sandbox')
                            ->required(),
                        TextInput::make('display_name'),
                    ]),

                Section::make('Credentials & settings')
                    ->schema([
                        KeyValue::make('credentials_encrypted_json')
                            ->label('Credentials')
                            ->keyLabel('Key')
                            ->valueLabel('Value')
                            ->default(['app_token' => '', 'secret_key' => ''])
                            ->helperText('Stored encrypted. Sumsub: app_token (WebSDK app token) and secret_key (webhook signing secret).')
                            ->columnSpanFull(),
                        CodeEditor::make('settings_json')
                            ->label('Settings (JSON)')
                            ->language(Language::Json)
                            ->helperText('Optional provider settings as JSON. Sumsub example: {"level_name": "basic-kyc-level"}.')
                            ->formatStateUsing(fn ($state): string => filled($state)
                                ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
                                : '')
                            ->dehydrateStateUsing(fn (?string $state) => filled($state) ? json_decode($state, true) : null)
                            ->rule(fn (): Closure => function (string $attribute, $value, Closure $fail): void {
                                if (blank($value)) {
                                    return;
                                }
                                $decoded = json_decode($value, true);
                                if (json_last_error() !== JSON_ERROR_NONE) {
                                    $fail('Settings must be valid JSON.');

                                    return;
                                }
                                if (! is_array($decoded)) {
                                    $fail('Settings must be a JSON object.');
                                }
                            })
                            ->columnSpanFull(),
                    ]),

                Section::make('Behaviour')
                    ->columns(2)
                    ->schema([
                        Toggle::make('auto_pull_documents')
                            ->helperText('Pull verified documents from the provider into the client record.'),
                        Toggle::make('auto_apply_verdicts')
                            ->helperText('Promote the verification level automatically on an approved verdict.'),
                        Select::make('kyc_address_mismatch_policy')
                            ->label('Address mismatch policy')
                            ->options([
                                'flag_for_admin_review' => 'Flag for admin review',
                                'auto_overwrite_with_kyc_address' => 'Auto-overwrite with KYC address',
                            ])
                            ->default('flag_for_admin_review')
                            ->required()
                            ->helperText('What to do when the client\'s stated address differs from the KYC provider\'s.'),
                        Toggle::make('is_active')
                            ->default(true),
                    ]),

                Section::make('Eligibility')
                    ->description('Which clients are eligible for this KYC flow. Leave empty for all clients.')
                    ->schema([
                        RuleBuilder::make('eligibility_rules_json')
                            ->label('')
                            ->forSubject(Client::class),
                    ]),
            ]);
    }
}
