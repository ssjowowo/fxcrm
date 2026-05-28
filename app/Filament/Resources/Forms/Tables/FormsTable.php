<?php

namespace App\Filament\Resources\Forms\Tables;

use App\Models\Form as FormModel;
use App\Services\Forms\FormFieldComponentBuilder;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FormsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->badge()->searchable()->sortable(),
                TextColumn::make('name')
                    ->label('Name')
                    ->state(fn (FormModel $r) => $r->label())
                    ->searchable(query: fn ($query, $search) => $query->where('code', 'like', "%{$search}%")),
                TextColumn::make('version')->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'published' => 'success',
                        'archived' => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('submissions_count')
                    ->label('Submissions')
                    ->counts('submissions')
                    ->badge(),
                TextColumn::make('updated_at')->dateTime()->since()->sortable(),
            ])
            ->defaultSort('code')
            ->filters([
                SelectFilter::make('status')->options([
                    'draft' => 'Draft',
                    'published' => 'Published',
                    'archived' => 'Archived',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('preview')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalHeading(fn (FormModel $r) => 'Preview: '.$r->label())
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->schema(fn (FormModel $r) => FormFieldComponentBuilder::componentsFor($r)),
                Action::make('publish')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->visible(fn (FormModel $r) => $r->status !== 'published')
                    ->requiresConfirmation()
                    ->action(function (FormModel $r) {
                        $r->update(['status' => 'published']);
                        Notification::make()->title('Form published')->success()->send();
                    }),
                Action::make('archive')
                    ->icon('heroicon-o-archive-box')
                    ->color('gray')
                    ->visible(fn (FormModel $r) => $r->status === 'published')
                    ->requiresConfirmation()
                    ->action(fn (FormModel $r) => $r->update(['status' => 'archived'])),
                Action::make('duplicate')
                    ->icon('heroicon-o-document-duplicate')
                    ->action(function (FormModel $r) {
                        $copy = $r->replicate(['version']);
                        $copy->code = $r->code.'_copy';
                        $copy->status = 'draft';
                        $copy->version = 1;
                        $copy->save();
                        Notification::make()->title('Form duplicated')->success()->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No forms yet')
            ->emptyStateDescription('Create your first form to collect structured data from clients.');
    }
}
