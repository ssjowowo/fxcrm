<?php

namespace App\Filament\Resources\KycConfigurations\Pages;

use App\Filament\Resources\KycConfigurations\KycConfigurationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKycConfigurations extends ListRecords
{
    protected static string $resource = KycConfigurationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
