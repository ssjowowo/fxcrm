<?php

namespace App\Filament\Pages;

use App\Models\ScreeningMatch;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class SanctionsMatchReview extends Page
{
    protected string $view = 'filament.pages.sanctions-match-review';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static string|UnitEnum|null $navigationGroup = 'Compliance';

    protected static ?int $navigationSort = 50;

    protected static ?string $title = 'Sanctions Match Review';

    public string $tab = 'all_open';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('screening_match.review') ?? false;
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
    }

    /** @return Collection<int, ScreeningMatch> */
    public function getMatches(): Collection
    {
        $brandId = Filament::getTenant()?->getKey();

        return ScreeningMatch::query()
            ->with('screeningRecord')
            ->whereHas('screeningRecord', fn ($q) => $q->where('brand_id', $brandId))
            ->where('status', 'open')
            ->when($this->tab === 'high_confidence', fn ($q) => $q->where('match_confidence', '>=', 85))
            ->when($this->tab === 'pep', fn ($q) => $q->whereHas('screeningRecord', fn ($r) => $r->where('screening_type', 'pep')))
            ->when($this->tab === 'adverse_media', fn ($q) => $q->whereHas('screeningRecord', fn ($r) => $r->where('screening_type', 'adverse_media')))
            ->orderByDesc('match_confidence')
            ->limit(100)
            ->get();
    }

    public function clearMatch(int $matchId): void
    {
        $match = ScreeningMatch::findOrFail($matchId);

        if ($match->match_confidence >= 85 && ! auth()->user()->can('screening_match.clear_high_confidence')) {
            \Filament\Notifications\Notification::make()
                ->title('High-confidence matches require elevated permission')->danger()->send();

            return;
        }

        $match->update([
            'status' => 'cleared_false_positive',
            'reviewed_by_user_id' => auth()->id(),
            'reviewed_at' => now(),
            'action_taken_code' => 'no_action',
        ]);

        \Filament\Notifications\Notification::make()->title('Match cleared')->success()->send();
    }

    public function confirmMatch(int $matchId): void
    {
        $match = ScreeningMatch::findOrFail($matchId);
        $match->update([
            'status' => 'confirmed_true_match',
            'reviewed_by_user_id' => auth()->id(),
            'reviewed_at' => now(),
            'action_taken_code' => 'case_opened',
        ]);

        \Filament\Notifications\Notification::make()->title('Match confirmed — compliance case flagged')->warning()->send();
    }
}
