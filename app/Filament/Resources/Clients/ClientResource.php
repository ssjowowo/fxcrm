<?php

namespace App\Filament\Resources\Clients;

use App\Filament\Resources\Clients\Pages\CreateClient;
use App\Filament\Resources\Clients\Pages\EditClient;
use App\Filament\Resources\Clients\Pages\ListClients;
use App\Filament\Resources\Clients\Pages\ViewClient;
use App\Filament\Resources\Clients\Schemas\ClientForm;
use App\Filament\Resources\Clients\Schemas\ClientInfolist;
use App\Filament\Resources\Clients\Tables\ClientsTable;
use App\Models\Client;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class ClientResource extends Resource
{
    protected static ?string $model = Client::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Acquisition';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'email';

    protected static ?string $tenantOwnershipRelationshipName = 'brand';

    public static function form(Schema $schema): Schema
    {
        return ClientForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ClientInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClientsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\Resources\Clients\RelationManagers\TimelineRelationManager::class,
            \App\Filament\Resources\Clients\RelationManagers\NotesRelationManager::class,
            \App\Filament\Resources\Clients\RelationManagers\RemindersRelationManager::class,
            \App\Filament\Resources\Clients\RelationManagers\TasksRelationManager::class,
            \App\Filament\Resources\Clients\RelationManagers\CallsRelationManager::class,
            \App\Filament\Resources\Clients\RelationManagers\FormSubmissionsRelationManager::class,
            \App\Filament\Resources\Clients\RelationManagers\DocumentsRelationManager::class,
            \App\Filament\Resources\Clients\RelationManagers\OnboardingProgressRelationManager::class,
            \App\Filament\Resources\Clients\RelationManagers\KycSubmissionsRelationManager::class,
            \App\Filament\Resources\Clients\RelationManagers\ScreeningRecordsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClients::route('/'),
            'create' => CreateClient::route('/create'),
            'view' => ViewClient::route('/{record}'),
            'edit' => EditClient::route('/{record}/edit'),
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
