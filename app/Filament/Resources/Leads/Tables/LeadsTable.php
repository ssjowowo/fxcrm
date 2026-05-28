<?php

namespace App\Filament\Resources\Leads\Tables;

use App\Actions\Leads\ConvertLeadToClientAction;
use App\Models\Lead;
use App\Models\LeadAttribution;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No leads yet')
            ->emptyStateDescription('Install the JS tracker on your landing pages or add one manually.')
            ->columns([
                TextColumn::make('full_name')
                    ->label('Name')
                    ->state(fn (Lead $r) => $r->full_name)
                    ->searchable(['first_name', 'last_name']),
                TextColumn::make('email')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('phone')
                    ->toggleable(),
                TextColumn::make('country_code')
                    ->badge()
                    ->color('info'),
                TextColumn::make('attributions.utm_source')
                    ->label('Source')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),
                TextColumn::make('address_verification_status')
                    ->label('Address')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'verified_by_kyc_provider',
                        'verified_by_proof_of_address_document',
                        'verified_by_address_lookup_api' => 'success',
                        'pending_verification' => 'warning',
                        'disputed' => 'danger',
                        default => 'gray',
                    })
                    ->toggleable(),
                TextColumn::make('assignedUser.name')
                    ->label('Assigned')
                    ->toggleable(),
                TextColumn::make('team.name')
                    ->label('Team')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('country_code')
                    ->options(\App\Filament\Resources\Leads\Schemas\LeadForm::countryOptions())
                    ->multiple(),
                SelectFilter::make('team')
                    ->relationship('team', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('utm_source')
                    ->label('UTM source')
                    ->multiple()
                    ->options(fn () => LeadAttribution::query()
                        ->whereNotNull('utm_source')
                        ->distinct()
                        ->pluck('utm_source', 'utm_source')
                        ->all())
                    ->query(fn (Builder $q, array $data) => filled($data['values'] ?? null)
                        ? $q->whereHas('attributions', fn ($a) => $a->whereIn('utm_source', $data['values']))
                        : $q),
                SelectFilter::make('utm_medium')
                    ->label('UTM medium')
                    ->multiple()
                    ->options(fn () => LeadAttribution::query()
                        ->whereNotNull('utm_medium')
                        ->distinct()
                        ->pluck('utm_medium', 'utm_medium')
                        ->all())
                    ->query(fn (Builder $q, array $data) => filled($data['values'] ?? null)
                        ? $q->whereHas('attributions', fn ($a) => $a->whereIn('utm_medium', $data['values']))
                        : $q),
                SelectFilter::make('utm_campaign')
                    ->label('UTM campaign')
                    ->multiple()
                    ->options(fn () => LeadAttribution::query()
                        ->whereNotNull('utm_campaign')
                        ->distinct()
                        ->pluck('utm_campaign', 'utm_campaign')
                        ->all())
                    ->query(fn (Builder $q, array $data) => filled($data['values'] ?? null)
                        ? $q->whereHas('attributions', fn ($a) => $a->whereIn('utm_campaign', $data['values']))
                        : $q),
                TernaryFilter::make('has_phone')
                    ->label('Has phone')
                    ->queries(
                        true: fn ($q) => $q->whereNotNull('phone'),
                        false: fn ($q) => $q->whereNull('phone'),
                        blank: fn ($q) => $q,
                    ),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('convertToClient')
                    ->label('Convert to client')
                    ->icon(Heroicon::ArrowRightCircle)
                    ->color('success')
                    ->visible(fn (Lead $r) => $r->client === null)
                    ->requiresConfirmation()
                    ->modalDescription('This creates a Client record linked to this Lead. Locale and address propagate. Lead remains for audit.')
                    ->action(function (Lead $record) {
                        $client = app(ConvertLeadToClientAction::class)->execute($record);
                        Notification::make()
                            ->title('Converted to client')
                            ->body("Client #{$client->getKey()} created")
                            ->success()
                            ->send();

                        return redirect(\App\Filament\Resources\Clients\ClientResource::getUrl('edit', [
                            'record' => $client,
                            'tenant' => filament()->getTenant(),
                        ]));
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
