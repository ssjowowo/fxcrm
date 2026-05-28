<?php

namespace App\Filament\Pages;

use App\Models\ClientOnboardingProgress;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class OnboardingProgress extends Page
{
    protected string $view = 'filament.pages.onboarding-progress';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Onboarding';

    protected static ?int $navigationSort = 40;

    protected static ?string $title = 'Onboarding Progress';

    /** @return array<string, int> */
    public function getStats(): array
    {
        $base = ClientOnboardingProgress::query()
            ->where('brand_id', Filament::getTenant()?->getKey());

        return [
            'in_progress' => (clone $base)->where('status', 'in_progress')->count(),
            'completed_today' => (clone $base)->where('status', 'completed')
                ->whereDate('completed_at', today())->count(),
            'abandoned' => (clone $base)->where('status', 'abandoned')->count(),
        ];
    }

    /** @return Collection<int, ClientOnboardingProgress> */
    public function getRows(): Collection
    {
        return ClientOnboardingProgress::query()
            ->with(['client', 'flow'])
            ->where('brand_id', Filament::getTenant()?->getKey())
            ->latest('last_activity_at')
            ->limit(100)
            ->get();
    }
}
