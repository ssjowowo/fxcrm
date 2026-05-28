<x-filament-panels::page>
    <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3">
        <label style="font-size: 0.875rem; font-weight: 600;">Subject type:</label>
        <select wire:model.live="subjectClass"
                class="w-full sm:w-auto"
                style="padding: 0.375rem 0.5rem; border-radius: 0.375rem; border: 1px solid rgba(107,114,128,0.3); font-size: 0.875rem;">
            @foreach ($this->getSubjectChoices() as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <livewire:rule-builder
        wire:model="tree"
        :subject-class="$subjectClass"
        :key="'rule-builder-'.$subjectClass" />
</x-filament-panels::page>
