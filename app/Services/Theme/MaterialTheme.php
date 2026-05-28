<?php

namespace App\Services\Theme;

/**
 * Turn a Material Design 3 tonal palette into a stylesheet that maps the
 * standard M3 system tokens (`--md-sys-color-*`, `--md-sys-shape-*`,
 * `--md-sys-elevation-*`) AND Filament's primary Tailwind shades
 * (`--color-primary-{50..950}`) onto the brand's tones.
 *
 * Light theme lives in `:root`; dark theme overrides go under `.dark` (matches
 * how Filament toggles dark mode).
 */
class MaterialTheme
{
    /**
     * @param  array{primary: array<int, string>, secondary: array<int, string>, tertiary: array<int, string>, neutral: array<int, string>, neutralVariant: array<int, string>, error: array<int, string>}  $palette
     */
    public function css(array $palette): string
    {
        $p = $palette['primary'];
        $s = $palette['secondary'];
        $t = $palette['tertiary'];
        $n = $palette['neutral'];
        $nv = $palette['neutralVariant'];
        $e = $palette['error'];

        // Map Filament's Tailwind primary shades to M3 tones (500 = M3 primary main).
        // Filament reads `--primary-{shade}` as the source variable and aliases it
        // to `--color-primary-{shade}` for Tailwind v4 utilities. Override both so
        // every consumer (`var(--primary-500)` in Filament's own CSS AND `bg-primary-500`
        // Tailwind utilities) picks up the brand's M3 colour.
        $filamentPrimary = [
            50 => $p[99], 100 => $p[95], 200 => $p[90], 300 => $p[80],
            400 => $p[60], 500 => $p[40], 600 => $p[30], 700 => $p[20],
            800 => $p[10], 900 => $p[10], 950 => $p[0],
        ];

        $lines = [':root {'];
        foreach ($filamentPrimary as $shade => $hex) {
            $lines[] = "    --primary-{$shade}: {$hex};";
            $lines[] = "    --color-primary-{$shade}: {$hex};";
        }

        // M3 system colour tokens — light theme.
        $light = [
            'primary' => $p[40], 'on-primary' => $p[100],
            'primary-container' => $p[90], 'on-primary-container' => $p[10],
            'secondary' => $s[40], 'on-secondary' => $s[100],
            'secondary-container' => $s[90], 'on-secondary-container' => $s[10],
            'tertiary' => $t[40], 'on-tertiary' => $t[100],
            'tertiary-container' => $t[90], 'on-tertiary-container' => $t[10],
            'error' => $e[40], 'on-error' => $e[100],
            'error-container' => $e[90], 'on-error-container' => $e[10],
            'background' => $n[99], 'on-background' => $n[10],
            'surface' => $n[99], 'on-surface' => $n[10],
            'surface-variant' => $nv[90], 'on-surface-variant' => $nv[30],
            'outline' => $nv[50], 'outline-variant' => $nv[80],
            'inverse-surface' => $n[20], 'inverse-on-surface' => $n[95],
            'inverse-primary' => $p[80], 'shadow' => '#000000',
        ];
        foreach ($light as $token => $value) {
            $lines[] = "    --md-sys-color-{$token}: {$value};";
        }

        // Shape tokens (M3 shape scale).
        $shapes = [
            'none' => '0',
            'extra-small' => '0.25rem',
            'small' => '0.5rem',
            'medium' => '0.75rem',
            'large' => '1rem',
            'extra-large' => '1.75rem',
            'full' => '9999px',
        ];
        foreach ($shapes as $name => $value) {
            $lines[] = "    --md-sys-shape-corner-{$name}: {$value};";
        }

        // Elevation tokens (Material 3 levels 0-5).
        $lines[] = '    --md-sys-elevation-level0: none;';
        $lines[] = '    --md-sys-elevation-level1: 0 1px 2px rgba(0,0,0,0.30), 0 1px 3px 1px rgba(0,0,0,0.15);';
        $lines[] = '    --md-sys-elevation-level2: 0 1px 2px rgba(0,0,0,0.30), 0 2px 6px 2px rgba(0,0,0,0.15);';
        $lines[] = '    --md-sys-elevation-level3: 0 1px 3px rgba(0,0,0,0.30), 0 4px 8px 3px rgba(0,0,0,0.15);';
        $lines[] = '    --md-sys-elevation-level4: 0 2px 3px rgba(0,0,0,0.30), 0 6px 10px 4px rgba(0,0,0,0.15);';
        $lines[] = '    --md-sys-elevation-level5: 0 4px 4px rgba(0,0,0,0.30), 0 8px 12px 6px rgba(0,0,0,0.15);';
        $lines[] = '}';

        // M3 dark theme tokens (Filament toggles .dark on <html>).
        $dark = [
            'primary' => $p[80], 'on-primary' => $p[20],
            'primary-container' => $p[30], 'on-primary-container' => $p[90],
            'secondary' => $s[80], 'on-secondary' => $s[20],
            'secondary-container' => $s[30], 'on-secondary-container' => $s[90],
            'tertiary' => $t[80], 'on-tertiary' => $t[20],
            'tertiary-container' => $t[30], 'on-tertiary-container' => $t[90],
            'error' => $e[80], 'on-error' => $e[20],
            'error-container' => $e[30], 'on-error-container' => $e[90],
            'background' => $n[10], 'on-background' => $n[90],
            'surface' => $n[10], 'on-surface' => $n[90],
            'surface-variant' => $nv[30], 'on-surface-variant' => $nv[80],
            'outline' => $nv[60], 'outline-variant' => $nv[30],
            'inverse-surface' => $n[90], 'inverse-on-surface' => $n[20],
            'inverse-primary' => $p[40],
        ];
        $lines[] = '.dark {';
        foreach ($dark as $token => $value) {
            $lines[] = "    --md-sys-color-{$token}: {$value};";
        }
        $lines[] = '}';

        return implode("\n", $lines);
    }
}
