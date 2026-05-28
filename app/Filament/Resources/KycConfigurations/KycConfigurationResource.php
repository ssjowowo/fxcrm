<?php

namespace App\Filament\Resources\KycConfigurations;

use App\Filament\Resources\KycConfigurations\Pages\CreateKycConfiguration;
use App\Filament\Resources\KycConfigurations\Pages\EditKycConfiguration;
use App\Filament\Resources\KycConfigurations\Pages\ListKycConfigurations;
use App\Filament\Resources\KycConfigurations\Schemas\KycConfigurationForm;
use App\Filament\Resources\KycConfigurations\Tables\KycConfigurationsTable;
use App\Models\KycConfiguration;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class KycConfigurationResource extends Resource
{
    protected static ?string $model = KycConfiguration::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Compliance';

    protected static ?string $tenantOwnershipRelationshipName = 'brand';

    public static function form(Schema $schema): Schema
    {
        return KycConfigurationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KycConfigurationsTable::configure($table);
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
            'index' => ListKycConfigurations::route('/'),
            'create' => CreateKycConfiguration::route('/create'),
            'edit' => EditKycConfiguration::route('/{record}/edit'),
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
