<x-filament-panels::page>
    @php($stats = $this->getStats())

    <div style="display: grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        @foreach (['in_progress' => 'In progress', 'completed_today' => 'Completed today', 'abandoned' => 'Abandoned'] as $key => $label)
            <div style="padding: 1rem; border: 1px solid rgba(107,114,128,0.2); border-radius: 0.5rem; background: white;" class="dark:!bg-gray-800 dark:!border-gray-700">
                <div style="font-size: 0.75rem; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">{{ $label }}</div>
                <div style="font-size: 1.75rem; font-weight: 700;">{{ $stats[$key] }}</div>
            </div>
        @endforeach
    </div>

    <table style="width: 100%; font-size: 0.875rem;">
        <thead>
            <tr style="text-align: left; border-bottom: 1px solid rgba(107,114,128,0.3);">
                <th style="padding: 0.5rem;">Client</th>
                <th>Flow</th>
                <th>Step</th>
                <th>Status</th>
                <th>Last activity</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($this->getRows() as $row)
                <tr style="border-bottom: 1px solid rgba(107,114,128,0.15);">
                    <td style="padding: 0.5rem;">{{ $row->client?->email ?? '#'.$row->client_id }}</td>
                    <td>{{ $row->flow?->code }}</td>
                    <td>{{ $row->current_step_index + 1 }}</td>
                    <td>{{ str_replace('_', ' ', $row->status) }}</td>
                    <td>{{ $row->last_activity_at?->diffForHumans() ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="padding: 1rem; color: rgb(107 114 128);">No active onboarding flows yet — define one in Onboarding Flows.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-filament-panels::page>
