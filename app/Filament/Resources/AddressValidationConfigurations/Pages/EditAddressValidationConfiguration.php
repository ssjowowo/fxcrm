<?php

namespace App\Filament\Resources\AddressValidationConfigurations\Pages;

use App\Filament\Resources\AddressValidationConfigurations\AddressValidationConfigurationResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditAddressValidationConfiguration extends EditRecord
{
    protected static string $resource = AddressValidationConfigurationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
