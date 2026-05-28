<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLead extends CreateRecord
{
    protected static string $resource = LeadResource::class;

    protected array $pendingCustomFields = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingCustomFields = $data['custom_fields'] ?? [];
        unset($data['custom_fields']);

        return $data;
    }

    protected function afterCreate(): void
    {
        if (! method_exists($this->record, 'setCustomField')) {
            return;
        }
        foreach ($this->pendingCustomFields as $code => $value) {
            $this->record->setCustomField($code, $value);
        }
    }
}
