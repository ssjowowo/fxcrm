@props([
    'options' => [],       // ['value' => 'Label', ...] or [['value' => 'a', 'label' => 'A', 'icon' => '...'], ...]
    'selected' => null,    // mixed | array (for multi)
    'multiple' => false,
    'name' => null,        // form name (sets a hidden input + radios) — optional
    'wireModel' => null,   // optional Livewire model attribute to bind clicks to
])

@php
    $normalized = [];
    foreach ($options as $key => $value) {
        if (is_array($value)) {
            $normalized[] = [
                'value' => $value['value'] ?? $key,
                'label' => $value['label'] ?? ($value['value'] ?? $key),
                'icon' => $value['icon'] ?? null,
            ];
        } else {
            $normalized[] = ['value' => $key, 'label' => $value, 'icon' => null];
        }
    }

    $selectedSet = $multiple
        ? collect((array) $selected)->map(fn ($v) => (string) $v)->all()
        : [(string) $selected];

    $isSelected = function (string $value) use ($selectedSet): bool {
        return in_array($value, $selectedSet, true);
    };
@endphp

<div
    {{ $attributes->merge(['class' => 'md-segmented-buttons']) }}
    role="group"
    style="display:inline-flex;border:1px solid var(--md-sys-color-outline);border-radius:var(--md-sys-shape-corner-medium);overflow:hidden;background:var(--md-sys-color-surface);"
>
    @foreach ($normalized as $i => $option)
        @php
            $active = $isSelected((string) $option['value']);
            $bg = $active ? 'var(--md-sys-color-secondary-container)' : 'transparent';
            $fg = $active ? 'var(--md-sys-color-on-secondary-container)' : 'var(--md-sys-color-on-surface)';
            $borderLeft = $i === 0 ? '0' : '1px solid var(--md-sys-color-outline)';
        @endphp
        <button
            type="button"
            @if ($wireModel) wire:click="$set('{{ $wireModel }}', {{ json_encode($option['value']) }})" @endif
            data-value="{{ $option['value'] }}"
            aria-pressed="{{ $active ? 'true' : 'false' }}"
            style="display:inline-flex;align-items:center;gap:0.4rem;background:{{ $bg }};color:{{ $fg }};border:0;border-left:{{ $borderLeft }};padding:0.5rem 1rem;font-size:0.85rem;font-weight:500;cursor:pointer;transition:background 120ms ease;"
        >
            @if ($active)
                <x-filament::icon icon="heroicon-m-check" style="width:1rem;height:1rem;" />
            @elseif ($option['icon'])
                <x-filament::icon :icon="$option['icon']" style="width:1rem;height:1rem;" />
            @endif
            <span>{{ $option['label'] }}</span>
        </button>
    @endforeach

    @if ($name)
        <input
            type="hidden"
            name="{{ $name }}{{ $multiple ? '[]' : '' }}"
            value="{{ $multiple ? implode(',', $selectedSet) : ($selectedSet[0] ?? '') }}"
        >
    @endif
</div>
