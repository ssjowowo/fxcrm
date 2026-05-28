<?php

namespace App\Filament\Resources\AddressValidationConfigurations\Pages;

use App\Filament\Resources\AddressValidationConfigurations\AddressValidationConfigurationResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAddressValidationConfiguration extends ViewRecord
{
    protected static string $resource = AddressValidationConfigurationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
