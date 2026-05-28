<x-filament-panels::page>
    <form wire:submit="upload">
        {{ $this->form }}
        <div style="margin-top: 1rem;">
            <x-filament::button type="submit">Upload</x-filament::button>
        </div>
    </form>

    <div style="margin-top: 2rem; display: flex; flex-direction: column; gap: 0.5rem;">
        <h3 style="font-weight: 600;">Your documents</h3>
        @forelse ($this->getDocuments() as $doc)
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.75rem 1rem; border: 1px solid rgba(107,114,128,0.2); border-radius: 0.5rem; background: white;" class="dark:!bg-gray-800 dark:!border-gray-700">
                <div>
                    <div style="font-weight: 600;">{{ $doc->documentType?->label() ?? $doc->document_type_id }}</div>
                    <div style="font-size: 0.75rem; color: rgb(107 114 128);">{{ str_replace('_', ' ', $doc->purpose) }}</div>
                </div>
                <span style="font-size: 0.75rem; padding: 0.2rem 0.6rem; border-radius: 9999px; background: rgba(107,114,128,0.15);">
                    {{ $doc->status->label() }}
                    @if ($doc->status->getValue() === 'rejected' && $doc->rejection_reason)
                        — {{ $doc->rejection_reason }}
                    @endif
                </span>
            </div>
        @empty
            <p style="color: rgb(107 114 128);">No documents uploaded yet.</p>
        @endforelse
    </div>
</x-filament-panels::page>
