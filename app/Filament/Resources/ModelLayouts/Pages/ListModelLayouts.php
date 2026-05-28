<?php

namespace App\Filament\Resources\ModelLayouts\Pages;

use App\Filament\Pages\LayoutBuilder;
use App\Filament\Resources\ModelLayouts\ModelLayoutResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListModelLayouts extends ListRecords
{
    protected static string $resource = ModelLayoutResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openBuilder')
                ->label('Open layout builder')
                ->icon(Heroicon::OutlinedSquares2x2)
                ->color('primary')
                ->url(fn () => LayoutBuilder::getUrl()),
        ];
    }
}
