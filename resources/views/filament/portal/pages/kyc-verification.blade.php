<x-filament-panels::page>
    @if ($hostedUrl)
        <div style="border: 1px solid rgba(107,114,128,0.2); border-radius: 0.5rem; overflow: hidden;">
            <iframe src="{{ $hostedUrl }}" style="width: 100%; height: 70vh; border: 0;" title="Identity verification"></iframe>
        </div>
    @else
        <p style="color: rgb(107 114 128);">Identity verification is not configured for your account yet.</p>
    @endif
</x-filament-panels::page>
