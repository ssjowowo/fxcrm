<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use App\Actions\Documents\ReviewDocumentAction;
use App\Models\Document;
use App\States\Document\Approved;
use App\States\Document\Rejected;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    protected static ?string $title = 'Documents';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-document-arrow-up';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('documentType.code')->label('Type')->badge(),
                TextColumn::make('purpose')->badge()->formatStateUsing(fn ($state) => str_replace('_', ' ', (string) $state)),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => $state->color()),
                TextColumn::make('uploaded_at')->since()->placeholder('—'),
                TextColumn::make('expiry_date')->date()->placeholder('—')->toggleable(),
                TextColumn::make('reviewedBy.name')->label('Reviewed by')->placeholder('—')->toggleable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordAction('view')
            ->recordActions([
                ViewAction::make()->infolist([
                    TextEntry::make('documentType.code')->label('Type')->badge(),
                    TextEntry::make('purpose')->badge()->formatStateUsing(fn ($state) => str_replace('_', ' ', (string) $state)),
                    TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => $state->label())->color(fn ($state) => $state->color()),
                    TextEntry::make('uploaded_at')->dateTime()->placeholder('—'),
                    TextEntry::make('reviewedBy.name')->label('Reviewed by')->placeholder('—'),
                    TextEntry::make('reviewed_at')->dateTime()->placeholder('—'),
                    TextEntry::make('expiry_date')->date()->placeholder('—'),
                    TextEntry::make('rejection_reason')->placeholder('—')->columnSpanFull(),
                ]),
                Action::make('approve')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (Document $r) => ! $r->status->equals(Approved::class))
                    ->requiresConfirmation()
                    ->action(fn (Document $r) => app(ReviewDocumentAction::class)->execute($r, auth()->user(), 'approved')),
                Action::make('reject')->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (Document $r) => ! $r->status->equals(Rejected::class))
                    ->schema([Textarea::make('reason')->label('Rejection reason')->required()])
                    ->action(fn (Document $r, array $data) => app(ReviewDocumentAction::class)->execute($r, auth()->user(), 'rejected', $data['reason'])),
            ])
            ->emptyStateHeading('No documents uploaded yet');
    }
}
