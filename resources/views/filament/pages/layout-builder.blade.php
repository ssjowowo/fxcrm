<x-filament-panels::page>
    @vite('resources/js/layout-builder.js')

    <style>
        .fxcrm-lb-targets {
            display: grid;
            grid-template-columns: 1fr;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        @media (min-width: 640px) {
            .fxcrm-lb-targets {
                grid-template-columns: 1fr 1fr;
            }
        }
        @media (min-width: 1024px) {
            .fxcrm-lb-targets {
                grid-template-columns: 1fr 1fr 2fr;
            }
        }
    </style>
    <div class="fxcrm-lb-targets">
        <div>
            <label style="display: block; font-size: 0.75rem; font-weight: 600; margin-bottom: 0.25rem;">Model</label>
            <select wire:model.live="modelType"
                    style="width: 100%; padding: 0.4rem 0.5rem; border-radius: 0.375rem; border: 1px solid rgba(107,114,128,0.3); font-size: 0.85rem;">
                @foreach ($this->getSupportedModels() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label style="display: block; font-size: 0.75rem; font-weight: 600; margin-bottom: 0.25rem;">Context</label>
            <select wire:model.live="context"
                    style="width: 100%; padding: 0.4rem 0.5rem; border-radius: 0.375rem; border: 1px solid rgba(107,114,128,0.3); font-size: 0.85rem;">
                @foreach ($this->getContexts() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label style="display: block; font-size: 0.75rem; font-weight: 600; margin-bottom: 0.25rem;">Role</label>
            <div style="display: flex; flex-wrap: wrap; gap: 0.25rem;">
                @foreach ($this->getRoles() as $value => $label)
                    <button type="button"
                            wire:click="$set('role', '{{ $value }}')"
                            style="padding: 0.3rem 0.6rem; border-radius: 0.25rem; border: 1px solid rgba(107,114,128,0.3); background: {{ ($role ?? '') === $value ? '#3b82f6' : 'transparent' }}; color: {{ ($role ?? '') === $value ? 'white' : 'inherit' }}; font-size: 0.75rem; cursor: pointer;">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    <livewire:layout-builder
        :model-type="$modelType"
        :context="$context"
        :role="$this->getRoleValue()"
        :key="'layout-builder-'.$modelType.'-'.$context.'-'.($role ?? 'all')" />
</x-filament-panels::page>
