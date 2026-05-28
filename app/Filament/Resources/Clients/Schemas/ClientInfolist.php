<?php

namespace App\Filament\Resources\Clients\Schemas;

use App\Models\Client;
use App\Models\CustomField;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class ClientInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Client')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Identity & locale')
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('first_name'),
                                        TextEntry::make('last_name'),
                                        TextEntry::make('email')->copyable(),
                                        TextEntry::make('phone')->placeholder('—'),
                                        TextEntry::make('locale')->badge(),
                                        IconEntry::make('two_factor_enabled')->label('2FA')->boolean(),
                                        TextEntry::make('assignedUser.name')->label('Assigned user')->placeholder('—'),
                                        TextEntry::make('team.name')->label('Team')->badge()->color('gray')->placeholder('—'),
                                        TextEntry::make('brand.name')->label('Brand'),
                                        TextEntry::make('lead.id')->label('Converted from Lead #')->placeholder('Direct sign-up'),
                                        TextEntry::make('created_at')->since(),
                                    ]),
                            ]),
                        Tab::make('Address')
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('country_code')->badge()->color('info'),
                                        TextEntry::make('address_verification_status')
                                            ->badge()
                                            ->color(fn ($state) => match ($state) {
                                                'verified_by_kyc_provider',
                                                'verified_by_proof_of_address_document',
                                                'verified_by_address_lookup_api' => 'success',
                                                'pending_verification' => 'warning',
                                                'disputed' => 'danger',
                                                default => 'gray',
                                            }),
                                        TextEntry::make('address_line_1')->placeholder('—')->columnSpanFull(),
                                        TextEntry::make('address_line_2')->placeholder('—')->columnSpanFull(),
                                        TextEntry::make('city')->placeholder('—'),
                                        TextEntry::make('state_or_region')->placeholder('—'),
                                        TextEntry::make('postal_code')->placeholder('—'),
                                        TextEntry::make('subdivision_code')->placeholder('—'),
                                        TextEntry::make('tax_residence_country_codes_json')
                                            ->label('Tax residence countries')
                                            ->badge()
                                            ->state(fn (Client $r) => $r->tax_residence_country_codes_json ?? [])
                                            ->placeholder('—'),
                                        IconEntry::make('is_us_tax_resident')->label('US tax resident')->boolean(),
                                        TextEntry::make('address_verified_at')->dateTime()->placeholder('—'),
                                    ]),
                            ]),
                        Tab::make('Attribution')
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('lead_source')
                                            ->label('Source')
                                            ->state(fn (Client $r) => $r->lead?->attributions()->latest('captured_at')->first()?->utm_source ?? '—')
                                            ->badge()->color('gray'),
                                        TextEntry::make('utm_medium')
                                            ->state(fn (Client $r) => $r->lead?->attributions()->latest('captured_at')->first()?->utm_medium ?? '—')
                                            ->badge()->color('gray'),
                                        TextEntry::make('utm_campaign')
                                            ->state(fn (Client $r) => $r->lead?->attributions()->latest('captured_at')->first()?->utm_campaign ?? '—')
                                            ->badge()->color('gray'),
                                        TextEntry::make('utm_content')
                                            ->state(fn (Client $r) => $r->lead?->attributions()->latest('captured_at')->first()?->utm_content ?? '—'),
                                        TextEntry::make('referrer')
                                            ->state(fn (Client $r) => $r->lead?->attributions()->latest('captured_at')->first()?->referrer ?? '—')
                                            ->columnSpanFull(),
                                        TextEntry::make('landing_page')
                                            ->state(fn (Client $r) => $r->lead?->attributions()->latest('captured_at')->first()?->landing_page ?? '—')
                                            ->columnSpanFull(),
                                        TextEntry::make('captured_at')
                                            ->state(fn (Client $r) => $r->lead?->attributions()->latest('captured_at')->first()?->captured_at?->diffForHumans() ?? '—'),
                                    ]),
                            ])
                            ->visible(fn (Client $r) => $r->lead_id !== null),
                        Tab::make('Custom fields')
                            ->schema(function (Client $record) {
                                $fields = CustomField::query()
                                    ->where('model_type', Client::class)
                                    ->where('is_active', true)
                                    ->whereIn('brand_id', array_filter([$record->brand_id, null], fn ($v) => $v !== false))
                                    ->orderBy('position')
                                    ->get();

                                if ($fields->isEmpty()) {
                                    return [TextEntry::make('_empty')
                                        ->label('')
                                        ->state('No custom fields defined for clients yet.')];
                                }

                                return $fields->map(fn (CustomField $f) => TextEntry::make("custom.{$f->code}")
                                    ->label($f->label())
                                    ->state(fn (Client $r) => $r->customField($f->code) ?? '—'))
                                    ->all();
                            })
                            ->visible(fn (Client $record) => CustomField::query()
                                ->where('model_type', Client::class)
                                ->where('is_active', true)
                                ->whereIn('brand_id', array_filter([$record->brand_id, null], fn ($v) => $v !== false))
                                ->exists()),
                        Tab::make('Activity')
                            ->schema([
                                \Filament\Schemas\Components\View::make('filament.partials.subject-timeline')
                                    ->viewData(fn (Client $record) => [
                                        'subjectType' => Client::class,
                                        'subjectId' => $record->getKey(),
                                    ])
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }
}
