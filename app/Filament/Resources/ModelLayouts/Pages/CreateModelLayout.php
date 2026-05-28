<?php

namespace App\Filament\Resources\ModelLayouts\Pages;

use App\Filament\Pages\LayoutBuilder;
use App\Filament\Resources\ModelLayouts\ModelLayoutResource;
use Filament\Resources\Pages\CreateRecord;

class CreateModelLayout extends CreateRecord
{
    protected static string $resource = ModelLayoutResource::class;

    public function mount(): void
    {
        redirect(LayoutBuilder::getUrl());
    }
}
