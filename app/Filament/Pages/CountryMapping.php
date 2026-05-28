<?php

namespace App\Filament\Pages;

use App\Models\CountryJurisdiction;
use App\Models\Jurisdiction;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use League\ISO3166\ISO3166;
use UnitEnum;

class CountryMapping extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.country-mapping';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = 'Tenancy';

    protected static ?int $navigationSort = 50;

    protected static ?string $title = 'Country Mapping';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('country_mapping.manage') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->defaultSort('country_code', 'asc')
            ->columns([
                TextColumn::make('country_code')
                    ->label('Code')
                    ->sortable()
                    ->searchable()
                    ->formatStateUsing(fn (string $state) => self::flag($state).' '.$state),
                TextColumn::make('country_name')
                    ->label('Country')
                    ->state(function (CountryJurisdiction $record) {
                        $names = collect(self::isoCountries())->keyBy('alpha2');

                        return $names[$record->country_code]['name'] ?? $record->country_code;
                    }),
                SelectColumn::make('jurisdiction_id')
                    ->label('Jurisdiction')
                    ->options(fn () => self::jurisdictionOptions())
                    ->selectablePlaceholder('— Unmapped —'),
                ToggleColumn::make('is_blocked_for_registration')
                    ->label('Blocked'),
                TextInputColumn::make('notes')
                    ->label('Notes'),
            ])
            ->filters([
                SelectFilter::make('jurisdiction_id')
                    ->label('Jurisdiction')
                    ->options(fn () => ['__unmapped__' => 'Unmapped'] + self::jurisdictionOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        return match (true) {
                            ($data['value'] ?? null) === '__unmapped__' => $query->whereNull('jurisdiction_id'),
                            filled($data['value'] ?? null) => $query->where('jurisdiction_id', $data['value']),
                            default => $query,
                        };
                    }),
                TernaryFilter::make('is_blocked_for_registration')
                    ->label('Blocked')
                    ->placeholder('All'),
            ])
            ->bulkActions([
                BulkAction::make('assignToJurisdiction')
                    ->label('Assign to jurisdiction')
                    ->icon(Heroicon::OutlinedFlag)
                    ->schema([
                        Select::make('jurisdiction_id')
                            ->options(fn () => self::jurisdictionOptions())
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data): void {
                        $records->each(fn (CountryJurisdiction $row) => $row->update(['jurisdiction_id' => $data['jurisdiction_id']]));
                        Notification::make()->title('Countries updated')->success()->send();
                    }),
            ]);
    }

    protected function getTableQuery(): Builder
    {
        $tenant = Filament::getTenant();
        $brandId = $tenant?->getKey();

        if (! $brandId) {
            return CountryJurisdiction::query()->whereRaw('1=0');
        }

        $this->ensureCountryRowsForBrand($brandId);

        return CountryJurisdiction::query()->where('brand_id', $brandId);
    }

    protected function ensureCountryRowsForBrand(int $brandId): void
    {
        Cache::remember("country_mapping:seeded:{$brandId}", now()->addMinutes(10), function () use ($brandId) {
            $existing = CountryJurisdiction::query()
                ->where('brand_id', $brandId)
                ->pluck('country_code')
                ->all();

            $countries = collect(self::isoCountries());
            $missing = $countries
                ->reject(fn (array $c) => in_array($c['alpha2'], $existing, true))
                ->map(fn (array $c) => [
                    'brand_id' => $brandId,
                    'country_code' => $c['alpha2'],
                    'jurisdiction_id' => null,
                    'is_blocked_for_registration' => false,
                    'notes' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
                ->values()
                ->all();

            if (! empty($missing)) {
                CountryJurisdiction::query()->insert($missing);
            }

            return true;
        });

        $names = collect(self::isoCountries())->keyBy('alpha2');
        CountryJurisdiction::query()
            ->where('brand_id', $brandId)
            ->whereNull('country_code')
            ->delete();

        $this->annotateCountryNames($brandId, $names->all());
    }

    protected function annotateCountryNames(int $brandId, array $names): void
    {
        // country_name is not a column — we attach via select clause in query
    }

    public static function isoCountries(): array
    {
        return Cache::remember('iso3166.list', 86400, function () {
            $iso = new ISO3166;

            return collect($iso->all())
                ->map(fn ($c) => ['alpha2' => $c['alpha2'], 'name' => $c['name']])
                ->values()
                ->all();
        });
    }

    public static function jurisdictionOptions(): array
    {
        $tenant = Filament::getTenant();

        if (! $tenant) {
            return [];
        }

        return Jurisdiction::query()
            ->where('brand_id', $tenant->getKey())
            ->orderBy('display_name')
            ->pluck('display_name', 'id')
            ->all();
    }

    public static function flag(string $alpha2): string
    {
        $alpha2 = strtoupper($alpha2);
        if (strlen($alpha2) !== 2) {
            return '';
        }

        return mb_chr(0x1F1E6 + ord($alpha2[0]) - ord('A')).mb_chr(0x1F1E6 + ord($alpha2[1]) - ord('A'));
    }

    public function getViewData(): array
    {
        $names = collect(self::isoCountries())->keyBy('alpha2');

        return ['countryNames' => $names];
    }
}
