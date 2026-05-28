<?php

namespace App\Filament\Resources\ModelLayouts\Pages;

use App\Filament\Pages\LayoutBuilder;
use App\Filament\Resources\ModelLayouts\ModelLayoutResource;
use Filament\Resources\Pages\EditRecord;

class EditModelLayout extends EditRecord
{
    protected static string $resource = ModelLayoutResource::class;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        redirect(LayoutBuilder::getUrl([
            'model' => $this->record->model_type,
            'context' => $this->record->context,
            'role' => $this->record->role ?? '',
        ]));
    }
}
