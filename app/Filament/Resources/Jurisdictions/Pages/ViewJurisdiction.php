<?php

namespace App\Filament\Resources\Jurisdictions\Pages;

use App\Filament\Resources\Jurisdictions\JurisdictionResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewJurisdiction extends ViewRecord
{
    protected static string $resource = JurisdictionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
