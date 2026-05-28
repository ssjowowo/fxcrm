<?php

namespace App\Filament\Resources\KycSubmissions\Pages;

use App\Filament\Resources\KycSubmissions\KycSubmissionResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditKycSubmission extends EditRecord
{
    protected static string $resource = KycSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
