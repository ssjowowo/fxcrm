<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 0.5rem;">
        @forelse ($this->getRows() as $row)
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.75rem 1rem; background: white; border: 1px solid rgba(107,114,128,0.2); border-radius: 0.5rem;"
                 class="dark:!bg-gray-800 dark:!border-gray-700">
                <div>
                    <div style="font-weight: 600;">{{ $row['name'] }}</div>
                    <div style="font-size: 0.75rem; color: rgb(107 114 128);">
                        {{ $row['status'] }}
                        @if ($row['updated_at'])
                            · {{ $row['updated_at']->diffForHumans() }}
                        @endif
                    </div>
                </div>
                <x-filament::button :href="$row['url']" tag="a" size="sm"
                    :color="in_array($row['status_value'], ['none', 'draft', 'needs_revision']) ? 'primary' : 'gray'">
                    {{ in_array($row['status_value'], ['none', 'draft', 'needs_revision']) ? 'Continue' : 'View' }}
                </x-filament::button>
            </div>
        @empty
            <p style="color: rgb(107 114 128);">No forms available yet.</p>
        @endforelse
    </div>
</x-filament-panels::page>
