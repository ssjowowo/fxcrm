<x-filament-panels::page>
    @php($steps = $this->getSteps())

    @if (empty($steps))
        <p style="color: rgb(107 114 128);">No onboarding steps are configured for your account.</p>
    @else
        <ol style="display: flex; flex-direction: column; gap: 0.5rem; list-style: none; padding: 0; margin: 0 0 1.5rem;">
            @foreach ($steps as $step)
                <li style="display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem 1rem; border-radius: 0.5rem;
                    background: {{ $step['is_current'] ? 'rgba(14,165,233,0.10)' : 'rgba(107,114,128,0.05)' }};
                    border: 1px solid {{ $step['is_current'] ? 'rgba(14,165,233,0.4)' : 'rgba(107,114,128,0.2)' }};">
                    <span style="width: 1.5rem; height: 1.5rem; border-radius: 9999px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.75rem; color: white;
                        background: {{ $step['is_complete'] ? '#10b981' : ($step['is_current'] ? '#0ea5e9' : '#9ca3af') }};">
                        {{ $step['is_complete'] ? '✓' : $step['index'] + 1 }}
                    </span>
                    <div style="flex: 1;">
                        <div style="font-weight: 600; text-transform: capitalize;">{{ str_replace('_', ' ', $step['type']) }}</div>
                    </div>
                    @if ($step['is_current'] && ! $step['is_complete'] && $this->currentStepUrl())
                        <x-filament::button tag="a" :href="$this->currentStepUrl()" size="sm">Open step</x-filament::button>
                    @endif
                </li>
            @endforeach
        </ol>

        <x-filament::button wire:click="advance">
            Mark current step complete &amp; continue
        </x-filament::button>
    @endif
</x-filament-panels::page>
