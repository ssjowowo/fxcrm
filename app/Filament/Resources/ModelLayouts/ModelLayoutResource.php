<?php

namespace App\Filament\Resources\ModelLayouts;

use App\Filament\Resources\ModelLayouts\Pages\CreateModelLayout;
use App\Filament\Resources\ModelLayouts\Pages\EditModelLayout;
use App\Filament\Resources\ModelLayouts\Pages\ListModelLayouts;
use App\Filament\Resources\ModelLayouts\Pages\ViewModelLayout;
use App\Filament\Resources\ModelLayouts\Schemas\ModelLayoutForm;
use App\Filament\Resources\ModelLayouts\Schemas\ModelLayoutInfolist;
use App\Filament\Resources\ModelLayouts\Tables\ModelLayoutsTable;
use App\Models\ModelLayout;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ModelLayoutResource extends Resource
{
    protected static ?string $model = ModelLayout::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|\UnitEnum|null $navigationGroup = 'Customization';

    protected static ?int $navigationSort = 20;

    protected static ?string $tenantOwnershipRelationshipName = 'brand';

    public static function form(Schema $schema): Schema
    {
        return ModelLayoutForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ModelLayoutInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ModelLayoutsTable::configure($table);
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
            'index' => ListModelLayouts::route('/'),
            'create' => CreateModelLayout::route('/create'),
            'view' => ViewModelLayout::route('/{record}'),
            'edit' => EditModelLayout::route('/{record}/edit'),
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
