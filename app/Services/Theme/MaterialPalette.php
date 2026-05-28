<?php

namespace App\Services\Theme;

/**
 * Generate Material Design 3 tonal palettes from a seed colour.
 *
 * This is an HSL-based approximation of M3's official HCT-derived palettes —
 * close enough for theming, but deterministic and dependency-free. The set of
 * tones below matches the M3 spec; the role mapping (which tone fills which
 * surface/primary/etc. token) is applied by MaterialTheme.
 */
class MaterialPalette
{
    /** M3 reference tones. */
    public const TONES = [0, 10, 20, 30, 40, 50, 60, 70, 80, 90, 95, 99, 100];

    /**
     * @return array{primary: array<int, string>, secondary: array<int, string>, tertiary: array<int, string>, neutral: array<int, string>, neutralVariant: array<int, string>, error: array<int, string>}
     */
    public function generate(string $hex): array
    {
        [$h, $s] = $this->hexToHs($hex);

        $primarySat = max($s, 0.45);
        $secondarySat = max(min($s * 0.55, 0.30), 0.12);
        $tertiaryHue = fmod($h + 60.0, 360.0);

        return [
            'primary' => $this->tones($h, $primarySat),
            'secondary' => $this->tones($h, $secondarySat),
            'tertiary' => $this->tones($tertiaryHue, $primarySat),
            'neutral' => $this->tones($h, 0.04),
            'neutralVariant' => $this->tones($h, 0.08),
            'error' => self::ERROR_PALETTE,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function tones(float $hue, float $saturation): array
    {
        $palette = [];
        foreach (self::TONES as $tone) {
            $palette[$tone] = $this->hslToHex($hue, $saturation, $tone / 100);
        }

        return $palette;
    }

    /**
     * M3 default error palette (red). Hard-coded to match Material's reference.
     */
    private const ERROR_PALETTE = [
        0 => '#000000', 10 => '#410E0B', 20 => '#601410', 30 => '#8C1D18',
        40 => '#B3261E', 50 => '#DC362E', 60 => '#E46962', 70 => '#EC928E',
        80 => '#F2B8B5', 90 => '#F9DEDC', 95 => '#FCEEEE', 99 => '#FFFBF9',
        100 => '#FFFFFF',
    ];

    /**
     * @return array{0: float, 1: float} [hue (0-360), saturation (0-1)]
     */
    private function hexToHs(string $hex): array
    {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;

        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        $d = $max - $min;

        if ($d === 0.0) {
            return [0.0, 0.0];
        }

        $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);

        $h = match ($max) {
            $r => fmod((($g - $b) / $d) + ($g < $b ? 6 : 0), 6),
            $g => (($b - $r) / $d) + 2,
            default => (($r - $g) / $d) + 4,
        };

        return [$h * 60.0, $s];
    }

    private function hslToHex(float $h, float $s, float $l): string
    {
        $h = fmod($h, 360.0) / 360.0;

        if ($s === 0.0) {
            $v = (int) round($l * 255);

            return sprintf('#%02X%02X%02X', $v, $v, $v);
        }

        $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
        $p = 2 * $l - $q;

        $r = $this->hueToRgb($p, $q, $h + 1 / 3);
        $g = $this->hueToRgb($p, $q, $h);
        $b = $this->hueToRgb($p, $q, $h - 1 / 3);

        return sprintf(
            '#%02X%02X%02X',
            (int) round($r * 255),
            (int) round($g * 255),
            (int) round($b * 255),
        );
    }

    private function hueToRgb(float $p, float $q, float $t): float
    {
        if ($t < 0) {
            $t += 1;
        }
        if ($t > 1) {
            $t -= 1;
        }
        if ($t < 1 / 6) {
            return $p + ($q - $p) * 6 * $t;
        }
        if ($t < 1 / 2) {
            return $q;
        }
        if ($t < 2 / 3) {
            return $p + ($q - $p) * (2 / 3 - $t) * 6;
        }

        return $p;
    }
}
