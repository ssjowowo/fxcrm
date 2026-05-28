<?php

namespace App\Filament\Resources\KycSubmissions;

use App\Filament\Resources\KycSubmissions\Pages\CreateKycSubmission;
use App\Filament\Resources\KycSubmissions\Pages\EditKycSubmission;
use App\Filament\Resources\KycSubmissions\Pages\ListKycSubmissions;
use App\Filament\Resources\KycSubmissions\Pages\ViewKycSubmission;
use App\Filament\Resources\KycSubmissions\Schemas\KycSubmissionForm;
use App\Filament\Resources\KycSubmissions\Schemas\KycSubmissionInfolist;
use App\Filament\Resources\KycSubmissions\Tables\KycSubmissionsTable;
use App\Models\KycSubmission;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class KycSubmissionResource extends Resource
{
    protected static ?string $model = KycSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Compliance';

    protected static ?string $tenantOwnershipRelationshipName = 'brand';

    public static function form(Schema $schema): Schema
    {
        return KycSubmissionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return KycSubmissionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KycSubmissionsTable::configure($table);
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
            'index' => ListKycSubmissions::route('/'),
            'create' => CreateKycSubmission::route('/create'),
            'view' => ViewKycSubmission::route('/{record}'),
            'edit' => EditKycSubmission::route('/{record}/edit'),
        ];
    }
}
