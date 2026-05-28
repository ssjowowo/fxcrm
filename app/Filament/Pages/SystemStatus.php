<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class SystemStatus extends Page
{
    protected string $view = 'filament.pages.system-status';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 90;

    protected static ?string $title = 'System Status';

    protected ?string $pollingInterval = '30s';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('system_status.view') ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->can('system_status.view') ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refreshNow')
                ->label('Refresh now')
                ->icon(Heroicon::ArrowPath)
                ->action(function (): void {
                    \App\Jobs\Health\RecomputeQueueHealthJob::dispatchSync();
                    Notification::make()->title('Health states refreshed')->success()->send();
                }),
        ];
    }

    protected function getViewData(): array
    {
        return [
            'containers' => $this->containers(),
            'scheduledTasks' => $this->scheduledTasks(),
            'queues' => $this->queues(),
            'providers' => $this->providers(),
        ];
    }

    private function containers(): array
    {
        return DB::table('container_heartbeats')
            ->orderBy('container_role')
            ->orderBy('instance_id')
            ->get()
            ->map(function ($row) {
                $age = now()->diffInSeconds($row->last_seen_at, absolute: true);
                $status = match (true) {
                    $age <= 60 => 'fresh',
                    $age <= 300 => 'stale',
                    default => 'offline',
                };

                return [
                    'role' => $row->container_role,
                    'instance' => $row->instance_id,
                    'last_seen_at' => $row->last_seen_at,
                    'status' => $status,
                    'age_seconds' => $age,
                ];
            })
            ->all();
    }

    private function scheduledTasks(): array
    {
        return DB::table('scheduled_task_runs')
            ->orderByDesc('started_at')
            ->limit(20)
            ->get()
            ->all();
    }

    private function queues(): array
    {
        return DB::table('queue_health_snapshots')
            ->select('queue_name', DB::raw('MAX(recorded_at) as recorded_at'), DB::raw('MAX(depth) as depth'))
            ->groupBy('queue_name')
            ->orderBy('queue_name')
            ->get()
            ->all();
    }

    private function providers(): array
    {
        return DB::table('provider_health_snapshots')
            ->select('provider_key', DB::raw('MAX(recorded_at) as recorded_at'), DB::raw('MAX(status) as status'))
            ->groupBy('provider_key')
            ->orderBy('provider_key')
            ->get()
            ->all();
    }
}
