<x-filament-panels::page>
    <form wire:submit="submit">
        {{ $this->form }}

        <div style="display: flex; gap: 0.75rem; margin-top: 1rem;">
            <x-filament::button type="button" color="gray" wire:click="saveDraft">
                Save draft
            </x-filament::button>
            <x-filament::button type="submit">
                Submit
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
