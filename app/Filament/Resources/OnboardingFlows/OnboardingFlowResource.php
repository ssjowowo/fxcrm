<?php

namespace App\Filament\Resources\OnboardingFlows;

use App\Filament\Resources\OnboardingFlows\Pages\CreateOnboardingFlow;
use App\Filament\Resources\OnboardingFlows\Pages\EditOnboardingFlow;
use App\Filament\Resources\OnboardingFlows\Pages\ListOnboardingFlows;
use App\Filament\Resources\OnboardingFlows\Schemas\OnboardingFlowSchema;
use App\Filament\Resources\OnboardingFlows\Tables\OnboardingFlowsTable;
use App\Models\OnboardingFlow;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class OnboardingFlowResource extends Resource
{
    protected static ?string $model = OnboardingFlow::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRocketLaunch;

    protected static string|UnitEnum|null $navigationGroup = 'Onboarding';

    protected static ?int $navigationSort = 30;

    protected static ?string $tenantOwnershipRelationshipName = 'brand';

    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Schema $schema): Schema
    {
        return OnboardingFlowSchema::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OnboardingFlowsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOnboardingFlows::route('/'),
            'create' => CreateOnboardingFlow::route('/create'),
            'edit' => EditOnboardingFlow::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
