<?php

namespace App\Filament\Pages;

use App\Models\BrandOnboardingSetting;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class OnboardingSettings extends Page
{
    protected string $view = 'filament.pages.onboarding-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Onboarding';

    protected static ?int $navigationSort = 90;

    protected static ?string $title = 'Onboarding Settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('onboarding_flow.publish') ?? false;
    }

    public function mount(): void
    {
        $settings = $this->settings();
        $this->form->fill([
            'portal_gate_mode' => $settings->portal_gate_mode,
            'abandon_after_days' => $settings->abandon_after_days,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Portal onboarding gate')
                    ->schema([
                        Radio::make('portal_gate_mode')
                            ->label('Gate mode')
                            ->options([
                                'hard_redirect' => 'Hard redirect — block all portal pages until onboarding is complete',
                                'soft_banner' => 'Soft banner — allow access but show a persistent reminder',
                            ])
                            ->required(),
                        TextInput::make('abandon_after_days')
                            ->numeric()
                            ->minValue(1)
                            ->required()
                            ->helperText('Flows with no activity for this many days are considered abandoned.'),
                    ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $this->settings()->update([
            'portal_gate_mode' => $data['portal_gate_mode'],
            'abandon_after_days' => (int) $data['abandon_after_days'],
        ]);

        Notification::make()->title('Settings saved')->success()->send();
    }

    private function settings(): BrandOnboardingSetting
    {
        return BrandOnboardingSetting::forBrand(Filament::getTenant()->getKey());
    }
}
