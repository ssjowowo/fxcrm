<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.5rem;">
        <x-filament::section>
            <x-slot name="heading">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    @svg('heroicon-o-server', ['style' => 'width: 20px; height: 20px; flex-shrink: 0;'])
                    <span>Containers</span>
                </div>
            </x-slot>
            @if (count($containers) === 0)
                <p style="font-size: 0.875rem; color: rgb(107 114 128);">
                    No container heartbeats yet — middleware will write rows as
                    web requests arrive.
                </p>
            @else
                <ul style="list-style: none; padding: 0; margin: 0;">
                    @foreach ($containers as $container)
                        <li style="display: flex; justify-content: space-between; padding: 0.25rem 0; border-bottom: 1px solid rgba(107,114,128,0.15);">
                            <span>
                                <strong>{{ $container['role'] }}</strong> ({{ $container['instance'] }})
                            </span>
                            <span style="color: {{ ['fresh' => '#10b981', 'stale' => '#f59e0b', 'offline' => '#ef4444'][$container['status']] }};">
                                {{ $container['status'] }} · {{ (int) $container['age_seconds'] }}s ago
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    @svg('heroicon-o-clock', ['style' => 'width: 20px; height: 20px; flex-shrink: 0;'])
                    <span>Scheduled tasks</span>
                </div>
            </x-slot>
            @if (count($scheduledTasks) === 0)
                <p style="font-size: 0.875rem; color: rgb(107 114 128);">
                    No scheduled task runs yet — listeners write rows once the
                    scheduler executes a task.
                </p>
            @else
                <ul style="list-style: none; padding: 0; margin: 0;">
                    @foreach ($scheduledTasks as $task)
                        <li style="display: flex; justify-content: space-between; padding: 0.25rem 0; border-bottom: 1px solid rgba(107,114,128,0.15);">
                            <span>{{ $task->task_name }}</span>
                            <span style="color: {{ ['success' => '#10b981', 'failed' => '#ef4444', 'overdue' => '#ef4444', 'running' => '#3b82f6'][$task->status] ?? '#6b7280' }};">
                                {{ $task->status }} · {{ $task->started_at }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    @svg('heroicon-o-bolt', ['style' => 'width: 20px; height: 20px; flex-shrink: 0;'])
                    <span>Providers</span>
                </div>
            </x-slot>
            @if (count($providers) === 0)
                <p style="font-size: 0.875rem; color: rgb(107 114 128);">
                    No external providers configured yet — fills in M2.3 / M3.2 / M3.5 / M6.1.
                </p>
            @else
                <ul style="list-style: none; padding: 0; margin: 0;">
                    @foreach ($providers as $provider)
                        <li style="display: flex; justify-content: space-between; padding: 0.25rem 0; border-bottom: 1px solid rgba(107,114,128,0.15);">
                            <span>{{ $provider->provider_key }}</span>
                            <span>{{ $provider->status }} · {{ $provider->recorded_at }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    @svg('heroicon-o-queue-list', ['style' => 'width: 20px; height: 20px; flex-shrink: 0;'])
                    <span>Queues</span>
                </div>
            </x-slot>
            @if (count($queues) === 0)
                <p style="font-size: 0.875rem; color: rgb(107 114 128);">
                    No queue health snapshots yet — populated every minute by
                    RecomputeQueueHealthJob.
                </p>
            @else
                <ul style="list-style: none; padding: 0; margin: 0;">
                    @foreach ($queues as $queue)
                        <li style="display: flex; justify-content: space-between; padding: 0.25rem 0; border-bottom: 1px solid rgba(107,114,128,0.15);">
                            <span>{{ $queue->queue_name }}</span>
                            <span>{{ (int) $queue->depth }} jobs · {{ $queue->recorded_at }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
