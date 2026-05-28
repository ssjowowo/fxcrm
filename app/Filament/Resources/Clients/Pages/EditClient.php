<?php

namespace App\Filament\Resources\Clients\Pages;

use App\Filament\Resources\Clients\ClientResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditClient extends EditRecord
{
    protected static string $resource = ClientResource::class;

    protected array $pendingCustomFields = [];

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (method_exists($this->record, 'getAllCustomFields')) {
            $data['custom_fields'] = $this->record->getAllCustomFields();
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingCustomFields = $data['custom_fields'] ?? [];
        unset($data['custom_fields']);

        return $data;
    }

    protected function afterSave(): void
    {
        if (! method_exists($this->record, 'setCustomField')) {
            return;
        }
        foreach ($this->pendingCustomFields as $code => $value) {
            $this->record->setCustomField($code, $value);
        }
    }
}
