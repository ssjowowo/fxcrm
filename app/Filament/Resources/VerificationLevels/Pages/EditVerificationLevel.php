<?php

namespace App\Filament\Resources\VerificationLevels\Pages;

use App\Filament\Resources\VerificationLevels\VerificationLevelResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditVerificationLevel extends EditRecord
{
    protected static string $resource = VerificationLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
