<?php

namespace App\Filament\Portal\Pages;

use App\Filament\Resources\Leads\Schemas\LeadForm;
use App\Models\Client;
use App\Models\Language;
use App\Support\CountryAddressFormatService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class MyProfile extends Page
{
    protected string $view = 'filament.portal.pages.my-profile';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUser;

    protected static ?int $navigationSort = 10;

    protected static ?string $title = 'My Profile';

    public ?array $data = [];

    public function mount(): void
    {
        $client = $this->client();
        $this->data = [
            'first_name' => $client->first_name,
            'last_name' => $client->last_name,
            'email' => $client->email,
            'phone' => $client->phone,
            'locale' => $client->locale,
            'two_factor_enabled' => $client->two_factor_enabled,
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Grid::make(2)
                    ->schema([
                        Section::make('Identity & locale')
                            ->columnSpan(1)
                            ->schema([
                                TextInput::make('first_name')
                                    ->required()
                                    ->maxLength(80),
                                TextInput::make('last_name')
                                    ->required()
                                    ->maxLength(80),
                                TextInput::make('email')
                                    ->label('Email')
                                    ->disabled()
                                    ->helperText('Email changes require contacting support.'),
                                TextInput::make('phone')
                                    ->tel()
                                    ->maxLength(40),
                                Select::make('locale')
                                    ->label('Language')
                                    ->options(fn () => Language::query()
                                        ->where('is_active', true)
                                        ->pluck('name', 'code'))
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function (?string $state): void {
                                        if ($state) {
                                            $this->client()->update(['locale' => $state]);
                                            app()->setLocale($state);
                                            Notification::make()->title('Language updated')->success()->send();
                                        }
                                    }),
                                Toggle::make('two_factor_enabled')
                                    ->label('Two-factor auth')
                                    ->disabled()
                                    ->helperText('2FA setup wires in M5.'),
                            ]),
                        Section::make('Address')
                            ->columnSpan(1)
                            ->schema(fn () => self::addressDisplaySchema($this->client())),
                    ]),
            ]);
    }

    /** @return array<int, \Filament\Schemas\Components\Component> */
    public static function addressDisplaySchema(Client $client): array
    {
        $hasAddress = $client->hasCompleteAddress();

        return [
            \Filament\Forms\Components\Placeholder::make('address_summary')
                ->label('Current address')
                ->content(fn () => $hasAddress
                    ? trim(implode("\n", array_filter([
                        $client->address_line_1,
                        $client->address_line_2,
                        trim("{$client->city} {$client->postal_code}"),
                        $client->state_or_region,
                        $client->country_code,
                    ])))
                    : 'No address on file. Add one below.')
                ->columnSpanFull(),
            \Filament\Forms\Components\Placeholder::make('verification_status')
                ->label('Verification status')
                ->content(fn () => ucwords(str_replace('_', ' ', (string) $client->address_verification_status))),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('updateAddress')
                ->label('Update address')
                ->icon(Heroicon::OutlinedMapPin)
                ->schema([
                    Select::make('country_code')
                        ->label('Country')
                        ->options(LeadForm::countryOptions())
                        ->searchable()
                        ->preload()
                        ->required()
                        ->live()
                        ->default(fn () => $this->client()->country_code)
                        ->columnSpanFull(),
                    Grid::make(2)
                        ->visible(fn (Get $get) => filled($get('country_code')))
                        ->schema([
                            TextInput::make('address_line_1')
                                ->label(fn (Get $get) => self::addressLabel($get('country_code'), 'address_line_1'))
                                ->default(fn () => $this->client()->address_line_1)
                                ->required(),
                            TextInput::make('address_line_2')
                                ->label(fn (Get $get) => self::addressLabel($get('country_code'), 'address_line_2'))
                                ->default(fn () => $this->client()->address_line_2),
                            TextInput::make('city')
                                ->label(fn (Get $get) => self::addressLabel($get('country_code'), 'city'))
                                ->default(fn () => $this->client()->city)
                                ->required(),
                            TextInput::make('state_or_region')
                                ->label(fn (Get $get) => self::addressLabel($get('country_code'), 'state_or_region'))
                                ->default(fn () => $this->client()->state_or_region),
                            TextInput::make('state_or_region_code')
                                ->label('State/region code')
                                ->default(fn () => $this->client()->state_or_region_code),
                            TextInput::make('postal_code')
                                ->label(fn (Get $get) => self::addressLabel($get('country_code'), 'postal_code'))
                                ->default(fn () => $this->client()->postal_code)
                                ->required(),
                        ]),
                ])
                ->action(function (array $data): void {
                    $this->client()->update($data);
                    Notification::make()
                        ->title('Address updated')
                        ->body('Verification will need to be redone.')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function save(): void
    {
        $payload = collect($this->data)
            ->only(['first_name', 'last_name', 'phone', 'locale'])
            ->filter(fn ($v) => $v !== null)
            ->all();

        $this->client()->update($payload);

        Notification::make()->title('Profile updated')->success()->send();
    }

    protected function client(): Client
    {
        $user = auth('portal')->user();

        if (! $user instanceof Client) {
            abort(403, 'Portal authentication required.');
        }

        return $user;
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
