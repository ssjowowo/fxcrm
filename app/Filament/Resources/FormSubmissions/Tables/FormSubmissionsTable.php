<?php

namespace App\Filament\Resources\FormSubmissions\Tables;

use App\Actions\Forms\ReviewSubmissionAction;
use App\Models\FormSubmission;
use App\States\FormSubmission\Approved;
use App\States\FormSubmission\Rejected;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FormSubmissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('form.code')->label('Form')->badge()->searchable(),
                TextColumn::make('version_at_submission')->label('v')->toggleable(),
                TextColumn::make('subject_type')
                    ->label('Subject')
                    ->formatStateUsing(fn (?string $state, FormSubmission $r) => class_basename((string) $state).' #'.$r->subject_id),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => $state->color()),
                TextColumn::make('submitted_at')->dateTime()->since()->sortable(),
                TextColumn::make('reviewedBy.name')->label('Reviewed by')->placeholder('—')->toggleable(),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'submitted' => 'Submitted',
                    'under_review' => 'Under review',
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
                    'needs_revision' => 'Needs revision',
                ]),
                SelectFilter::make('form')->relationship('form', 'code'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (FormSubmission $r) => ! $r->status->equals(Approved::class))
                    ->schema([Textarea::make('notes')->label('Review notes')])
                    ->action(fn (FormSubmission $r, array $data) => app(ReviewSubmissionAction::class)
                        ->execute($r, auth()->user(), 'approved', $data['notes'] ?? null)),
                Action::make('reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (FormSubmission $r) => ! $r->status->equals(Rejected::class))
                    ->schema([Textarea::make('notes')->label('Reason')->required()])
                    ->action(fn (FormSubmission $r, array $data) => app(ReviewSubmissionAction::class)
                        ->execute($r, auth()->user(), 'rejected', $data['notes'])),
                Action::make('needsRevision')
                    ->label('Request revision')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->schema([Textarea::make('notes')->label('What needs changing')->required()])
                    ->action(fn (FormSubmission $r, array $data) => app(ReviewSubmissionAction::class)
                        ->execute($r, auth()->user(), 'needs_revision', $data['notes'])),
            ])
            ->emptyStateHeading('No submissions to review');
    }
}
