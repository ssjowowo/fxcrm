<x-filament-panels::page>
    <div style="display: flex; gap: 0.5rem; margin-bottom: 1rem;">
        @foreach (['all_open' => 'All Open', 'high_confidence' => 'High-Confidence (≥85)', 'pep' => 'PEP', 'adverse_media' => 'Adverse Media'] as $key => $label)
            <button type="button" wire:click="setTab('{{ $key }}')"
                style="padding: 0.35rem 0.75rem; border-radius: 0.375rem; font-size: 0.8rem; cursor: pointer; border: 1px solid rgba(107,114,128,0.3);
                background: {{ $tab === $key ? '#3b82f6' : 'transparent' }}; color: {{ $tab === $key ? 'white' : 'inherit' }};">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <table style="width: 100%; font-size: 0.875rem;">
        <thead>
            <tr style="text-align: left; border-bottom: 1px solid rgba(107,114,128,0.3);">
                <th style="padding: 0.5rem;">Type</th>
                <th>Entity</th>
                <th>Source</th>
                <th>Confidence</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($this->getMatches() as $match)
                <tr style="border-bottom: 1px solid rgba(107,114,128,0.15);">
                    <td style="padding: 0.5rem;">{{ str_replace('_', ' ', $match->screeningRecord?->screening_type) }}</td>
                    <td>{{ $match->listed_entity_name }}</td>
                    <td>{{ $match->listed_entity_source }}</td>
                    <td>
                        <span style="font-weight: 600; color: {{ $match->match_confidence >= 85 ? '#b91c1c' : '#b45309' }};">
                            {{ number_format($match->match_confidence, 0) }}%
                        </span>
                    </td>
                    <td style="display: flex; gap: 0.5rem; padding: 0.5rem 0;">
                        <x-filament::button size="xs" color="gray" wire:click="clearMatch({{ $match->id }})">Clear</x-filament::button>
                        <x-filament::button size="xs" color="danger" wire:click="confirmMatch({{ $match->id }})">Confirm</x-filament::button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" style="padding: 1rem; color: rgb(107 114 128);">No open matches in this queue.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-filament-panels::page>
