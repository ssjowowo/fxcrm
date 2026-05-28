<?php

namespace App\Filament\Resources\KycConfigurations\Pages;

use App\Filament\Resources\KycConfigurations\KycConfigurationResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditKycConfiguration extends EditRecord
{
    protected static string $resource = KycConfigurationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
