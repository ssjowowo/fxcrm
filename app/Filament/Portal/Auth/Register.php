<?php

namespace App\Filament\Portal\Auth;

use App\Models\Brand;
use App\Models\Client;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rules\Unique;
use SensitiveParameter;

class Register extends BaseRegister
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getBrandFormComponent(),
                TextInput::make('first_name')
                    ->label('First name')
                    ->required()
                    ->maxLength(80)
                    ->autofocus(),
                TextInput::make('last_name')
                    ->label('Last name')
                    ->required()
                    ->maxLength(80),
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }

    protected function getBrandFormComponent(): Component
    {
        $brands = Brand::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id');

        return Select::make('brand_id')
            ->label('Brand')
            ->options($brands)
            ->default($brands->count() === 1 ? $brands->keys()->first() : null)
            ->required()
            ->live()
            ->native(false)
            ->selectablePlaceholder(false);
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Email address')
            ->email()
            ->required()
            ->maxLength(255)
            // Email is unique per brand (matching the clients table constraint).
            ->unique(
                table: Client::class,
                column: 'email',
                modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('brand_id', $get('brand_id')),
            );
    }

    protected function getPasswordFormComponent(): Component
    {
        // No manual Hash::make here — the Client model casts `password` as
        // `hashed`, so it is hashed once on create. Pre-hashing would risk
        // double-hashing.
        return TextInput::make('password')
            ->label('Password')
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->required()
            ->rule(Password::default())
            ->same('passwordConfirmation')
            ->validationAttribute('password');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRegistration(#[SensitiveParameter] array $data): Model
    {
        $data['locale'] ??= 'en';

        return Client::create($data);
    }
}
