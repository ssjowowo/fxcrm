<?php

namespace App\Filament\Resources\Jurisdictions;

use App\Filament\Resources\Jurisdictions\Pages\CreateJurisdiction;
use App\Filament\Resources\Jurisdictions\Pages\EditJurisdiction;
use App\Filament\Resources\Jurisdictions\Pages\ListJurisdictions;
use App\Filament\Resources\Jurisdictions\Pages\ViewJurisdiction;
use App\Filament\Resources\Jurisdictions\Schemas\JurisdictionForm;
use App\Filament\Resources\Jurisdictions\Schemas\JurisdictionInfolist;
use App\Filament\Resources\Jurisdictions\Tables\JurisdictionsTable;
use App\Models\Jurisdiction;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class JurisdictionResource extends Resource
{
    protected static ?string $model = Jurisdiction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Tenancy';

    protected static ?int $navigationSort = 40;

    protected static ?string $recordTitleAttribute = 'display_name';

    protected static ?string $tenantOwnershipRelationshipName = 'brand';

    public static function form(Schema $schema): Schema
    {
        return JurisdictionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return JurisdictionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JurisdictionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJurisdictions::route('/'),
            'create' => CreateJurisdiction::route('/create'),
            'view' => ViewJurisdiction::route('/{record}'),
            'edit' => EditJurisdiction::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
