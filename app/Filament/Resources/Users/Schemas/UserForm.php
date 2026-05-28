<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Resources\Brands\Schemas\BrandForm;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Identity')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(120),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->minLength(12)
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null)
                            ->dehydrated(fn ($state) => filled($state))
                            ->required(fn (string $operation) => $operation === 'create')
                            ->visibleOn(['create'])
                            ->columnSpanFull(),
                    ]),
                Section::make('Preferences')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('locale')
                            ->options(BrandForm::LOCALES)
                            ->default('en')
                            ->required()
                            ->native(false),
                        Toggle::make('two_factor_enabled')
                            ->disabled()
                            ->helperText('Wired in M5')
                            ->inline(false),
                    ]),
                Section::make('Roles & access')
                    ->description('Roles apply to the current brand.')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('roles')
                            ->label('Roles')
                            ->relationship(
                                name: 'roles',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->where(
                                    fn (Builder $q) => $q->whereNull('roles.brand_id')
                                        ->orWhere('roles.brand_id', Filament::getTenant()?->getKey()),
                                ),
                            )
                            ->multiple()
                            ->preload()
                            ->searchable()
                            // spatie/laravel-permission sets the team (brand) foreign key on sync;
                            // a raw pivot attach would not, so route the save through syncRoles().
                            ->saveRelationshipsUsing(fn (User $record, array $state) => $record->syncRoles($state))
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
