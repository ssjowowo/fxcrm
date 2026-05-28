<?php

namespace App\Filament\Resources\Leads\Schemas;

use App\Filament\CustomFields\CustomFieldInfolistBuilder;
use App\Models\Lead;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class LeadInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $customFieldSections = CustomFieldInfolistBuilder::sectionsFromLayout(Lead::class);

        return $schema
            ->components([
                Tabs::make('Lead')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Identity')
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('brand.name')->label('Brand'),
                                        TextEntry::make('status')->badge(),
                                        TextEntry::make('first_name')->placeholder('—'),
                                        TextEntry::make('last_name')->placeholder('—'),
                                        TextEntry::make('email')->label('Email address')->placeholder('—')->copyable(),
                                        TextEntry::make('phone')->placeholder('—'),
                                        TextEntry::make('assignedUser.name')->label('Assigned user')->placeholder('—'),
                                        TextEntry::make('team.name')->label('Team')->badge()->color('gray')->placeholder('—'),
                                        TextEntry::make('created_at')->since(),
                                    ]),
                            ]),
                        Tab::make('Address')
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('country_code')->badge()->color('info'),
                                        TextEntry::make('address_verification_status')->badge(),
                                        TextEntry::make('address_line_1')->placeholder('—')->columnSpanFull(),
                                        TextEntry::make('address_line_2')->placeholder('—')->columnSpanFull(),
                                        TextEntry::make('city')->placeholder('—'),
                                        TextEntry::make('state_or_region')->placeholder('—'),
                                        TextEntry::make('postal_code')->placeholder('—'),
                                        TextEntry::make('subdivision_code')->placeholder('—'),
                                        IconEntry::make('is_us_tax_resident')->label('US tax resident')->boolean(),
                                        TextEntry::make('address_verified_at')->dateTime()->placeholder('—'),
                                    ]),
                            ]),
                        Tab::make('Custom fields')
                            ->schema($customFieldSections)
                            ->visible(! empty($customFieldSections)),
                    ]),
            ]);
    }
}
