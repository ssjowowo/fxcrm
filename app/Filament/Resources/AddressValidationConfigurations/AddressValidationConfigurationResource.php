<?php

namespace App\Filament\Resources\AddressValidationConfigurations;

use App\Filament\Resources\AddressValidationConfigurations\Pages\CreateAddressValidationConfiguration;
use App\Filament\Resources\AddressValidationConfigurations\Pages\EditAddressValidationConfiguration;
use App\Filament\Resources\AddressValidationConfigurations\Pages\ListAddressValidationConfigurations;
use App\Filament\Resources\AddressValidationConfigurations\Pages\ViewAddressValidationConfiguration;
use App\Filament\Resources\AddressValidationConfigurations\Schemas\AddressValidationConfigurationForm;
use App\Filament\Resources\AddressValidationConfigurations\Schemas\AddressValidationConfigurationInfolist;
use App\Filament\Resources\AddressValidationConfigurations\Tables\AddressValidationConfigurationsTable;
use App\Models\AddressValidationConfiguration;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AddressValidationConfigurationResource extends Resource
{
    protected static ?string $model = AddressValidationConfiguration::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|\UnitEnum|null $navigationGroup = 'Tenancy';

    protected static ?int $navigationSort = 60;

    protected static ?string $tenantOwnershipRelationshipName = 'brand';

    public static function form(Schema $schema): Schema
    {
        return AddressValidationConfigurationForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AddressValidationConfigurationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AddressValidationConfigurationsTable::configure($table);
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
            'index' => ListAddressValidationConfigurations::route('/'),
            'create' => CreateAddressValidationConfiguration::route('/create'),
            'view' => ViewAddressValidationConfiguration::route('/{record}'),
            'edit' => EditAddressValidationConfiguration::route('/{record}/edit'),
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
