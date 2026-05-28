<?php

namespace App\Filament\Resources\AddressValidationConfigurations\Pages;

use App\Filament\Resources\AddressValidationConfigurations\AddressValidationConfigurationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAddressValidationConfigurations extends ListRecords
{
    protected static string $resource = AddressValidationConfigurationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
