<?php

namespace App\Filament\Resources\SystemEvents;

use App\Filament\Resources\SystemEvents\Pages\ListSystemEvents;
use App\Filament\Resources\SystemEvents\Tables\SystemEventsTable;
use App\Models\SystemEvent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SystemEventResource extends Resource
{
    protected static ?string $model = SystemEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static string|UnitEnum|null $navigationGroup = 'Activities';

    protected static ?int $navigationSort = 50;

    protected static ?string $tenantOwnershipRelationshipName = 'brand';

    protected static ?string $modelLabel = 'System event';

    public static function table(Table $table): Table
    {
        return SystemEventsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSystemEvents::route('/'),
        ];
    }
}
