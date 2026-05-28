<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use App\Actions\Forms\ReviewSubmissionAction;
use App\Models\FormSubmission;
use App\States\FormSubmission\Approved;
use App\States\FormSubmission\Rejected;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FormSubmissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'formSubmissions';

    protected static ?string $title = 'Forms';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-clipboard-document-check';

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
                TextColumn::make('form.code')->label('Form')->badge(),
                TextColumn::make('version_at_submission')->label('v')->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => $state->color()),
                TextColumn::make('submitted_at')->since()->placeholder('—'),
                TextColumn::make('reviewedBy.name')->label('Reviewed by')->placeholder('—')->toggleable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordAction('view')
            ->recordActions([
                ViewAction::make()->infolist([
                    TextEntry::make('form.code')->label('Form')->badge(),
                    TextEntry::make('version_at_submission')->label('Form version'),
                    TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => $state->label())->color(fn ($state) => $state->color()),
                    TextEntry::make('submitted_at')->dateTime()->placeholder('—'),
                    TextEntry::make('decision')->placeholder('—'),
                    TextEntry::make('reviewedBy.name')->label('Reviewed by')->placeholder('—'),
                    TextEntry::make('reviewed_at')->dateTime()->placeholder('—'),
                    TextEntry::make('review_notes')->placeholder('—')->columnSpanFull(),
                    KeyValueEntry::make('data_json')->label('Submitted answers')->columnSpanFull(),
                ]),
                Action::make('approve')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (FormSubmission $r) => ! $r->status->equals(Approved::class))
                    ->schema([Textarea::make('notes')->label('Review notes')])
                    ->action(fn (FormSubmission $r, array $data) => app(ReviewSubmissionAction::class)
                        ->execute($r, auth()->user(), 'approved', $data['notes'] ?? null)),
                Action::make('reject')->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (FormSubmission $r) => ! $r->status->equals(Rejected::class))
                    ->schema([Textarea::make('notes')->label('Reason')->required()])
                    ->action(fn (FormSubmission $r, array $data) => app(ReviewSubmissionAction::class)
                        ->execute($r, auth()->user(), 'rejected', $data['notes'])),
            ])
            ->emptyStateHeading('No form submissions yet');
    }
}
