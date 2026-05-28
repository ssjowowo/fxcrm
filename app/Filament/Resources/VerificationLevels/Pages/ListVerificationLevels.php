<?php

namespace App\Filament\Resources\VerificationLevels\Pages;

use App\Filament\Resources\VerificationLevels\VerificationLevelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVerificationLevels extends ListRecords
{
    protected static string $resource = VerificationLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
