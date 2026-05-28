<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use App\Models\Call;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CallsRelationManager extends RelationManager
{
    protected static string $relationship = 'calls';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-phone';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Hidden::make('agent_user_id')->default(fn () => auth()->id()),
                Hidden::make('brand_id')->default(fn () => filament()->getTenant()?->getKey()),
                Select::make('direction')
                    ->options(['inbound' => 'Inbound', 'outbound' => 'Outbound'])
                    ->required(),
                Select::make('outcome')
                    ->options([
                        'connected' => 'Connected',
                        'voicemail' => 'Voicemail',
                        'no_answer' => 'No answer',
                        'wrong_number' => 'Wrong number',
                        'do_not_call_request' => 'Do not call request',
                        'other' => 'Other',
                    ])
                    ->required(),
                DateTimePicker::make('started_at')->default(fn () => now())->required(),
                DateTimePicker::make('ended_at'),
                RichEditor::make('summary')->columnSpanFull(),
                SpatieMediaLibraryFileUpload::make('recording')
                    ->collection('recordings')
                    ->acceptedFileTypes(['audio/mpeg', 'audio/wav', 'audio/webm', 'audio/x-m4a', 'audio/mp4'])
                    ->maxSize(50_000)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('started_at', 'desc')
            ->columns([
                TextColumn::make('direction')->badge(),
                TextColumn::make('outcome')->badge()->color(fn (string $state) => match ($state) {
                    'connected' => 'success',
                    'voicemail', 'no_answer', 'wrong_number' => 'warning',
                    'do_not_call_request' => 'danger',
                    default => 'gray',
                }),
                TextColumn::make('agent.name')->label('Agent')->toggleable(),
                TextColumn::make('started_at')->dateTime()->sortable(),
                TextColumn::make('duration_seconds')->label('Duration')->state(fn (Call $r) => $r->duration_seconds ? gmdate('i:s', $r->duration_seconds) : '—'),
                IconColumn::make('recording')
                    ->label('Rec')
                    ->state(fn (Call $r) => $r->getFirstMedia('recordings') !== null)
                    ->boolean(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
