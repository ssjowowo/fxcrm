<?php

namespace App\Services\Theme;

use App\Models\Brand;
use Illuminate\Support\HtmlString;

/**
 * Produces a `<style>` tag carrying the per-tenant Material Design 3 tokens.
 * Falls back to the M3 baseline purple when no brand is in scope (e.g. login
 * and registration pages, which render outside tenant context).
 */
class MaterialThemeRenderer
{
    public function __construct(
        private readonly MaterialPalette $palette,
        private readonly MaterialTheme $theme,
    ) {}

    public function render(?Brand $brand): HtmlString
    {
        $color = $brand?->themeColor() ?? '#6750A4';
        $css = $this->theme->css($this->palette->generate($color));

        return new HtmlString('<style data-md-theme>'.$css.'</style>');
    }
}
