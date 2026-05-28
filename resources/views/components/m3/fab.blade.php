@props([
    'icon' => null,
    'label' => null,
    'href' => null,
    'variant' => 'primary', // primary | secondary | tertiary | surface
    'size' => 'medium',     // small | medium | large
    'extended' => false,
])

@php
    $palette = [
        'primary'   => ['bg' => 'var(--md-sys-color-primary-container)',  'fg' => 'var(--md-sys-color-on-primary-container)'],
        'secondary' => ['bg' => 'var(--md-sys-color-secondary-container)','fg' => 'var(--md-sys-color-on-secondary-container)'],
        'tertiary'  => ['bg' => 'var(--md-sys-color-tertiary-container)', 'fg' => 'var(--md-sys-color-on-tertiary-container)'],
        'surface'   => ['bg' => 'var(--md-sys-color-surface)',            'fg' => 'var(--md-sys-color-primary)'],
    ][$variant] ?? null;
    $bg = $palette['bg'] ?? 'var(--md-sys-color-primary-container)';
    $fg = $palette['fg'] ?? 'var(--md-sys-color-on-primary-container)';

    $dims = [
        'small'  => ['px' => '0.75rem', 'py' => '0.75rem', 'iconSize' => '1.25rem', 'radius' => 'var(--md-sys-shape-corner-medium)'],
        'medium' => ['px' => '1rem',    'py' => '1rem',    'iconSize' => '1.5rem',  'radius' => 'var(--md-sys-shape-corner-large)'],
        'large'  => ['px' => '1.75rem', 'py' => '1.75rem', 'iconSize' => '2.25rem', 'radius' => 'var(--md-sys-shape-corner-extra-large)'],
    ][$size] ?? null;
    $px = $extended ? '1.25rem' : ($dims['px'] ?? '1rem');
    $py = $dims['py'] ?? '1rem';
    $iconSize = $dims['iconSize'] ?? '1.5rem';
    $radius = $extended ? 'var(--md-sys-shape-corner-large)' : ($dims['radius'] ?? 'var(--md-sys-shape-corner-large)');

    $style = sprintf(
        'display:inline-flex;align-items:center;gap:0.5rem;background:%s;color:%s;padding:%s %s;border-radius:%s;box-shadow:var(--md-sys-elevation-level3);border:0;font-weight:600;font-size:0.875rem;text-decoration:none;cursor:pointer;transition:box-shadow 150ms ease;',
        $bg,
        $fg,
        $py,
        $px,
        $radius,
    );

    $tag = $href ? 'a' : 'button';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @else type="button" @endif
    {{ $attributes->merge(['class' => 'md-fab', 'style' => $style]) }}
    onmouseover="this.style.boxShadow='var(--md-sys-elevation-level4)'"
    onmouseout="this.style.boxShadow='var(--md-sys-elevation-level3)'"
>
    @if ($icon)
        <x-filament::icon :icon="$icon" :style="'width:'.$iconSize.';height:'.$iconSize.';flex:none;'" />
    @endif
    @if ($extended && $label)
        <span>{{ $label }}</span>
    @elseif (! $icon && $label)
        <span>{{ $label }}</span>
    @endif
    {{ $slot }}
</{{ $tag }}>
