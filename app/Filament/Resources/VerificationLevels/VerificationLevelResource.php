<?php

namespace App\Filament\Resources\VerificationLevels;

use App\Filament\Resources\VerificationLevels\Pages\CreateVerificationLevel;
use App\Filament\Resources\VerificationLevels\Pages\EditVerificationLevel;
use App\Filament\Resources\VerificationLevels\Pages\ListVerificationLevels;
use App\Filament\Resources\VerificationLevels\Schemas\VerificationLevelForm;
use App\Filament\Resources\VerificationLevels\Tables\VerificationLevelsTable;
use App\Models\VerificationLevel;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class VerificationLevelResource extends Resource
{
    protected static ?string $model = VerificationLevel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Onboarding';

    protected static ?string $tenantOwnershipRelationshipName = 'brand';

    public static function form(Schema $schema): Schema
    {
        return VerificationLevelForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VerificationLevelsTable::configure($table);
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
            'index' => ListVerificationLevels::route('/'),
            'create' => CreateVerificationLevel::route('/create'),
            'edit' => EditVerificationLevel::route('/{record}/edit'),
        ];
    }
}
