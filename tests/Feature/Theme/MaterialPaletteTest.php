<?php

namespace Tests\Feature\Theme;

use App\Models\Brand;
use App\Services\Theme\MaterialPalette;
use App\Services\Theme\MaterialTheme;
use App\Services\Theme\MaterialThemeRenderer;
use Tests\TestCase;

class MaterialPaletteTest extends TestCase
{
    public function test_generated_palette_contains_all_roles_and_tones(): void
    {
        $palette = app(MaterialPalette::class)->generate('#6750A4');

        foreach (['primary', 'secondary', 'tertiary', 'neutral', 'neutralVariant', 'error'] as $role) {
            $this->assertArrayHasKey($role, $palette, "missing role: {$role}");
            foreach (MaterialPalette::TONES as $tone) {
                $this->assertArrayHasKey($tone, $palette[$role], "missing tone {$tone} in {$role}");
                $this->assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $palette[$role][$tone]);
            }
        }

        $this->assertSame('#000000', $palette['primary'][0]);
        $this->assertSame('#FFFFFF', $palette['primary'][100]);
    }

    public function test_theme_css_exposes_filament_and_md_sys_tokens(): void
    {
        $palette = app(MaterialPalette::class)->generate('#6750A4');
        $css = app(MaterialTheme::class)->css($palette);

        // Both the Filament source variable AND Tailwind alias must be set.
        $this->assertStringContainsString('--primary-500:', $css);
        $this->assertStringContainsString('--color-primary-500:', $css);
        $this->assertStringContainsString('--md-sys-color-primary', $css);
        $this->assertStringContainsString('--md-sys-color-on-primary', $css);
        $this->assertStringContainsString('--md-sys-shape-corner-medium', $css);
        $this->assertStringContainsString('--md-sys-elevation-level1', $css);
        // dark theme block exists
        $this->assertStringContainsString('.dark {', $css);
    }

    public function test_renderer_uses_the_brand_theme_color(): void
    {
        $brand = Brand::factory()->create([
            'slug' => 'sky-theme',
            'name' => 'Sky Theme',
            'theme_color' => '#0EA5E9',
        ]);

        $html = (string) app(MaterialThemeRenderer::class)->render($brand);

        $this->assertStringStartsWith('<style data-md-theme>', $html);
        $this->assertStringContainsString('--color-primary-500', $html);
        $this->assertStringContainsString('.dark {', $html);
    }

    public function test_renderer_falls_back_to_baseline_purple_without_a_brand(): void
    {
        $html = (string) app(MaterialThemeRenderer::class)->render(null);

        $this->assertStringContainsString('--md-sys-color-primary', $html);
    }

    public function test_brand_theme_color_helper_normalises_bad_values(): void
    {
        $brand = new Brand(['theme_color' => 'not-a-hex']);
        $this->assertSame('#6750A4', $brand->themeColor());

        $brand = new Brand(['theme_color' => '#abcdef']);
        $this->assertSame('#abcdef', $brand->themeColor());
    }
}
