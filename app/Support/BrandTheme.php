<?php

namespace App\Support;

use App\Services\SiteContentManager;

class BrandTheme
{
    public const DEFAULT_HEX = '#673DE6';

    public const DEFAULT_FONT = 'inter';

    public const DEFAULT_TRANSITION_STYLE = 'curtain';

    public const DEFAULT_TRANSITION_SCOPE = 'both';

    /**
     * Curated smooth page-transition presets manageable by Super Admin.
     *
     * @return array<string, array{key: string, name: string, note: string, speed: string, icon: string}>
     */
    public static function pageTransitionStyles(): array
    {
        return [
            'curtain' => [
                'key' => 'curtain',
                'name' => 'Brand Curtain',
                'note' => 'Layered silk brand sweep with trailing tint ribbon and centered wordmark.',
                'speed' => '390 ms',
                'icon' => 'layers',
            ],
            'iris' => [
                'key' => 'iris',
                'name' => 'Radial Iris',
                'note' => 'Uniform-velocity circle with outer ripple ring expanding from your click.',
                'speed' => '420 ms',
                'icon' => 'sparkles',
            ],
            'layers' => [
                'key' => 'layers',
                'name' => 'Studio Shutters',
                'note' => 'Three staggered editorial columns sweeping smoothly in one flowing wave.',
                'speed' => '430 ms',
                'icon' => 'sliders',
            ],
            'fade' => [
                'key' => 'fade',
                'name' => 'Soft Mist',
                'note' => 'Frosted glass veil with depth settle and luminous top hairline.',
                'speed' => '260 ms',
                'icon' => 'eye',
            ],
        ];
    }

    public static function normalizeTransitionStyle(?string $style): string
    {
        $clean = strtolower(trim((string) $style));

        return array_key_exists($clean, self::pageTransitionStyles())
            ? $clean
            : self::DEFAULT_TRANSITION_STYLE;
    }

    public static function normalizeTransitionScope(?string $scope): string
    {
        $clean = strtolower(trim((string) $scope));

        return in_array($clean, ['both', 'admin', 'public'], true)
            ? $clean
            : self::DEFAULT_TRANSITION_SCOPE;
    }

    /**
     * Resolve effective page-transition config for 'admin' or 'public' layouts.
     *
     * @return array{enabled: bool, style: string, scope: string, active: bool, site_name: string}
     */
    public static function pageTransitionConfig(string $context = 'admin'): array
    {
        try {
            $siteData = SiteContentManager::all();
            $rawEnabled = $siteData['page_transitions_enabled'] ?? '1';
            $enabled = ! in_array(strtolower((string) $rawEnabled), ['0', 'false', 'off', ''], true);
            $style = self::normalizeTransitionStyle($siteData['page_transition_style'] ?? self::DEFAULT_TRANSITION_STYLE);
            $scope = self::normalizeTransitionScope($siteData['page_transition_scope'] ?? self::DEFAULT_TRANSITION_SCOPE);
            $siteName = trim((string) ($siteData['app_name'] ?? 'Fmmedia')) ?: 'Fmmedia';
        } catch (\Throwable) {
            $enabled = true;
            $style = self::DEFAULT_TRANSITION_STYLE;
            $scope = self::DEFAULT_TRANSITION_SCOPE;
            $siteName = 'Fmmedia';
        }

        $active = $enabled && ($scope === 'both' || $scope === $context);

        return [
            'enabled' => $enabled,
            'style' => $style,
            'scope' => $scope,
            'active' => $active,
            'site_name' => $siteName,
        ];
    }

    /**
     * Curated studio accent presets shown in General Settings.
     *
     * @return array<int, array{name: string, hex: string}>
     */
    public static function presets(): array
    {
        return [
            ['name' => 'Violet Studio', 'hex' => '#673DE6'],
            ['name' => 'Royal Indigo', 'hex' => '#4F46E5'],
            ['name' => 'Electric Blue', 'hex' => '#2563EB'],
            ['name' => 'Ocean Cyan', 'hex' => '#0284C7'],
            ['name' => 'Emerald Mint', 'hex' => '#059669'],
            ['name' => 'Teal Slate', 'hex' => '#0D9488'],
            ['name' => 'Crimson Rose', 'hex' => '#E11D48'],
            ['name' => 'Burnt Amber', 'hex' => '#D97706'],
            ['name' => 'Obsidian Ink', 'hex' => '#18181B'],
        ];
    }

    /**
     * Curated admin-panel typography families.
     * Local fonts are self-hosted via Vite; Web fonts load a single Google Fonts stylesheet on demand.
     *
     * @return array<string, array{key: string, name: string, note: string, source: string, sans: string, display: string, preview: string, href: ?string}>
     */
    public static function fonts(): array
    {
        return [
            'inter' => [
                'key' => 'inter',
                'name' => 'Inter',
                'note' => 'Neutral UI sans built for dense dashboards',
                'source' => 'Local',
                'sans' => 'Inter, "Plus Jakarta Sans", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
                'display' => '"Plus Jakarta Sans", Inter, ui-sans-serif, system-ui, sans-serif',
                'preview' => 'Inter, sans-serif',
                'href' => null,
            ],
            'plus-jakarta' => [
                'key' => 'plus-jakarta',
                'name' => 'Plus Jakarta Sans',
                'note' => 'Geometric warmth with clean numerals',
                'source' => 'Local',
                'sans' => '"Plus Jakarta Sans", Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
                'display' => '"Plus Jakarta Sans", Inter, ui-sans-serif, system-ui, sans-serif',
                'preview' => '"Plus Jakarta Sans", sans-serif',
                'href' => null,
            ],
            'dm-sans' => [
                'key' => 'dm-sans',
                'name' => 'DM Sans',
                'note' => 'Compact, crisp tone for editorial studios',
                'source' => 'Web',
                'sans' => '"DM Sans", Inter, ui-sans-serif, system-ui, -apple-system, sans-serif',
                'display' => '"DM Sans", "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif',
                'preview' => '"DM Sans", sans-serif',
                'href' => 'https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..600&display=swap',
            ],
            'manrope' => [
                'key' => 'manrope',
                'name' => 'Manrope',
                'note' => 'Balanced modern grotesque with sharp figures',
                'source' => 'Web',
                'sans' => '"Manrope", Inter, ui-sans-serif, system-ui, -apple-system, sans-serif',
                'display' => '"Manrope", "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif',
                'preview' => '"Manrope", sans-serif',
                'href' => 'https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap',
            ],
            'ibm-plex' => [
                'key' => 'ibm-plex',
                'name' => 'IBM Plex Sans',
                'note' => 'Structured precision for analytics & ops',
                'source' => 'Web',
                'sans' => '"IBM Plex Sans", Inter, ui-sans-serif, system-ui, -apple-system, sans-serif',
                'display' => '"IBM Plex Sans", Inter, ui-sans-serif, system-ui, sans-serif',
                'preview' => '"IBM Plex Sans", sans-serif',
                'href' => 'https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap',
            ],
            'onest' => [
                'key' => 'onest',
                'name' => 'Onest',
                'note' => 'Clean humanist geometry built for modern interfaces',
                'source' => 'Web',
                'sans' => '"Onest", Inter, ui-sans-serif, system-ui, -apple-system, sans-serif',
                'display' => '"Onest", "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif',
                'preview' => '"Onest", sans-serif',
                'href' => 'https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600;700&display=swap',
            ],
            'system' => [
                'key' => 'system',
                'name' => 'System UI',
                'note' => 'Zero-download native OS font stack',
                'source' => 'Native',
                'sans' => 'ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
                'display' => 'ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
                'preview' => 'system-ui, -apple-system, sans-serif',
                'href' => null,
            ],
        ];
    }

    /**
     * Normalize font key against curated catalog, falling back to DEFAULT_FONT.
     */
    public static function normalizeFont(?string $key): string
    {
        $clean = strtolower(trim((string) $key));
        $fonts = self::fonts();

        return array_key_exists($clean, $fonts) ? $clean : self::DEFAULT_FONT;
    }

    /**
     * Resolve the active admin panel font key from cached settings.
     */
    public static function currentFont(): string
    {
        try {
            $siteData = SiteContentManager::all();

            return self::normalizeFont($siteData['admin_font_family'] ?? self::DEFAULT_FONT);
        } catch (\Throwable) {
            return self::DEFAULT_FONT;
        }
    }

    /**
     * Return full definition for the given (or active) admin panel font.
     *
     * @return array{key: string, name: string, note: string, source: string, sans: string, display: string, preview: string, href: ?string}
     */
    public static function fontSpec(?string $key = null): array
    {
        $normalized = self::normalizeFont($key ?? self::currentFont());

        return self::fonts()[$normalized];
    }

    /**
     * Emit stylesheet link tag for web fonts (empty string for local/native stacks).
     */
    public static function fontLinkTag(?string $key = null): string
    {
        $spec = self::fontSpec($key);
        if (empty($spec['href'])) {
            return '';
        }

        $href = htmlspecialchars($spec['href'], ENT_QUOTES, 'UTF-8');

        return '<link rel="preconnect" href="https://fonts.googleapis.com">'
            .'<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
            .'<link id="admin-font-link" rel="stylesheet" href="'.$href.'">';
    }

    /**
     * Normalize 3- or 6-digit hex strings (with or without leading '#') to uppercase #RRGGBB.
     */
    public static function normalize(?string $hex, string $fallback = self::DEFAULT_HEX): string
    {
        $raw = strtoupper(ltrim(trim((string) $hex), '#'));

        if (preg_match('/^[A-F0-9]{6}$/', $raw) === 1) {
            return '#'.$raw;
        }

        if (preg_match('/^[A-F0-9]{3}$/', $raw) === 1) {
            return '#'.$raw[0].$raw[0].$raw[1].$raw[1].$raw[2].$raw[2];
        }

        return strtoupper($fallback);
    }

    /**
     * Resolve the active workspace primary brand color from cached settings.
     */
    public static function currentHex(): string
    {
        try {
            $siteData = SiteContentManager::all();

            return self::normalize($siteData['brand_primary_color'] ?? self::DEFAULT_HEX);
        } catch (\Throwable) {
            return self::DEFAULT_HEX;
        }
    }

    /**
     * Convert hex color to [r, g, b] integers (0-255).
     *
     * @return array{0: int, 1: int, 2: int}
     */
    public static function hexToRgb(string $hex): array
    {
        $clean = ltrim(self::normalize($hex), '#');

        return [
            (int) hexdec(substr($clean, 0, 2)),
            (int) hexdec(substr($clean, 2, 2)),
            (int) hexdec(substr($clean, 4, 2)),
        ];
    }

    /**
     * Convert [r, g, b] floats/ints (0-255) to uppercase #RRGGBB.
     */
    private static function rgbToHex(float $r, float $g, float $b): string
    {
        $clamp = static fn (float $v): int => max(0, min(255, (int) round($v)));

        return sprintf('#%02X%02X%02X', $clamp($r), $clamp($g), $clamp($b));
    }

    /**
     * Mix two hex colors: weight is the proportion of $hexA (0.0 to 1.0).
     */
    public static function mix(string $hexA, string $hexB, float $weight): string
    {
        $w = max(0.0, min(1.0, $weight));
        [$r1, $g1, $b1] = self::hexToRgb($hexA);
        [$r2, $g2, $b2] = self::hexToRgb($hexB);

        return self::rgbToHex(
            ($r1 * $w) + ($r2 * (1.0 - $w)),
            ($g1 * $w) + ($g2 * (1.0 - $w)),
            ($b1 * $w) + ($b2 * (1.0 - $w))
        );
    }

    /**
     * Compute WCAG 2.1 relative luminance (0.0 = black, 1.0 = white).
     */
    public static function luminance(string $hex): float
    {
        [$r, $g, $b] = self::hexToRgb($hex);
        $lin = static function (int $c): float {
            $s = $c / 255.0;

            return $s <= 0.03928 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4;
        };

        return (0.2126 * $lin($r)) + (0.7152 * $lin($g)) + (0.0722 * $lin($b));
    }

    /**
     * Compute WCAG 2.1 contrast ratio between two hex colors (1.0 to 21.0).
     */
    public static function contrastRatio(string $hexA, string $hexB): float
    {
        $la = self::luminance($hexA);
        $lb = self::luminance($hexB);
        $lighter = max($la, $lb);
        $darker = min($la, $lb);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    /**
     * Shift $fg toward white ('lighten') or black ('darken') until contrastRatio($fg, $bg) >= $minRatio.
     */
    public static function ensureContrast(string $fg, string $bg, float $minRatio = 4.5, string $direction = 'auto'): string
    {
        $candidate = self::normalize($fg);
        if (self::contrastRatio($candidate, $bg) >= $minRatio) {
            return $candidate;
        }

        if ($direction === 'auto') {
            $direction = self::luminance($bg) > 0.25 ? 'darken' : 'lighten';
        }

        $target = $direction === 'lighten' ? '#FFFFFF' : '#000000';
        for ($i = 1; $i <= 20; $i++) {
            $mixed = self::mix($candidate, $target, 1.0 - ($i * 0.05));
            if (self::contrastRatio($mixed, $bg) >= $minRatio) {
                return $mixed;
            }
        }

        return $target;
    }

    /**
     * Choose legible foreground ink (#FFFFFF or #0B0C10) for buttons/badges filled with $hex.
     */
    public static function onColor(string $hex): string
    {
        $whiteContrast = self::contrastRatio($hex, '#FFFFFF');
        $darkContrast = self::contrastRatio($hex, '#0B0C10');

        return $darkContrast > $whiteContrast ? '#0B0C10' : '#FFFFFF';
    }

    /**
     * Build WCAG-compliant CSS token palette for light and dark themes from a single hex.
     *
     * @return array<string, string>
     */
    public static function palette(?string $hex = null): array
    {
        $base = self::normalize($hex ?? self::currentHex());
        $lum = self::luminance($base);

        // Light mode derived ramp
        $onPrimary = self::onColor($base);
        $lightPrimary = $base;
        // Guard ultra-light colors (e.g. near-white) so primary fill stays distinct on white cards
        if ($lum > 0.85) {
            $lightPrimary = self::ensureContrast($base, '#FFFFFF', 2.4, 'darken');
            $onPrimary = self::onColor($lightPrimary);
        }

        if ($onPrimary === '#FFFFFF') {
            if ($lum < 0.015) {
                $hover = self::mix($lightPrimary, '#FFFFFF', 0.85);
                $pressed = self::mix($lightPrimary, '#FFFFFF', 0.74);
            } else {
                $hover = self::mix($lightPrimary, '#000000', 0.84);
                $pressed = self::mix($lightPrimary, '#000000', 0.72);
            }
            $onPrimaryHover = '#FFFFFF';
            $onPrimaryPressed = '#FFFFFF';
        } else {
            // Bright hues (e.g. yellow/cyan): darken tactically while keeping dark ink sharp
            $hover = self::mix($lightPrimary, '#000000', 0.89);
            $pressed = self::mix($lightPrimary, '#000000', 0.79);
            $onPrimaryHover = self::onColor($hover);
            $onPrimaryPressed = self::onColor($pressed);
        }

        $soft = self::mix($lightPrimary, '#FFFFFF', 0.10);
        $softHover = self::mix($lightPrimary, '#FFFFFF', 0.17);
        $tint = self::mix($lightPrimary, '#FFFFFF', 0.055);
        $border = self::mix($lightPrimary, '#FFFFFF', 0.30);
        // Ensure text/icon ink meets >= 4.7:1 even on the darker soft-hover surface
        $ink = self::ensureContrast(self::mix($lightPrimary, '#000000', 0.88), $softHover, 4.7, 'darken');
        $focusRing = self::ensureContrast(self::mix($lightPrimary, '#FFFFFF', 0.72), '#FFFFFF', 3.0, 'darken');

        // Dark mode derived ramp (surfaces: canvas #000000, card #0D0E12, elevated #14151C)
        if ($lum < 0.06) {
            // Very dark brands (e.g. Obsidian Ink #18181B): lift to crisp luminous slate with dark ink
            $darkBase = self::ensureContrast(self::mix($base, '#FFFFFF', 0.24), '#0D0E12', 9.0, 'lighten');
            $darkOnPrimary = '#0B0C10';
            $darkHover = self::mix($darkBase, '#FFFFFF', 0.82);
            $darkPressed = self::mix($darkBase, '#000000', 0.84);
            $darkOnPrimaryHover = self::onColor($darkHover);
            $darkOnPrimaryPressed = self::onColor($darkPressed);
        } else {
            // Chromatic hues: ensure visible separation from #0D0E12 while preserving rich saturation
            $darkBase = self::ensureContrast(self::mix($base, '#FFFFFF', 0.86), '#0D0E12', 3.6, 'lighten');
            $darkOnPrimary = self::onColor($darkBase);

            if ($darkOnPrimary === '#FFFFFF') {
                // Prefer lifting brightness on hover if white ink stays AA >= 4.5:1; otherwise deepen slightly
                $liftedHover = self::mix($darkBase, '#FFFFFF', 0.88);
                if (self::contrastRatio($liftedHover, '#FFFFFF') >= 4.5) {
                    $darkHover = $liftedHover;
                } else {
                    $deepHover = self::mix($darkBase, '#000000', 0.86);
                    $darkHover = self::contrastRatio($deepHover, '#0D0E12') >= 3.0 ? $deepHover : $liftedHover;
                }
                $deepPressed = self::mix($darkBase, '#000000', 0.78);
                $darkPressed = self::contrastRatio($deepPressed, '#0D0E12') >= 2.6 ? $deepPressed : self::mix($darkHover, '#000000', 0.88);
                $darkPressed = self::ensureContrast($darkPressed, '#FFFFFF', 4.5, 'darken');
            } else {
                // Bright chromatic fills in dark mode (e.g. yellow/cyan/amber): brighten on hover, deepen on active
                $darkHover = self::luminance($darkBase) > 0.92
                    ? self::mix($darkBase, '#000000', 0.90)
                    : self::mix($darkBase, '#FFFFFF', 0.84);
                $darkPressed = self::ensureContrast(self::mix($darkBase, '#000000', 0.86), '#0B0C10', 4.6, 'lighten');
            }

            $darkOnPrimaryHover = self::onColor($darkHover);
            $darkOnPrimaryPressed = self::onColor($darkPressed);
        }

        // Dark mode text/link ink must pass >= 5.2:1 on elevated dark cards (#14151C / #1A1B24)
        $darkTextSeed = $lum < 0.06 ? self::mix($base, '#FFFFFF', 0.14) : self::mix($base, '#FFFFFF', 0.48);
        $darkText = self::ensureContrast($darkTextSeed, '#1A1B24', 5.2, 'lighten');
        $darkFocusRing = self::ensureContrast($darkText, '#0D0E12', 4.5, 'lighten');

        [$r, $g, $b] = self::hexToRgb($lightPrimary);
        [$dr, $dg, $db] = self::hexToRgb($darkBase);

        return [
            'hex' => $base,
            'rgb' => "{$r}, {$g}, {$b}",
            'primary' => $lightPrimary,
            'hover' => $hover,
            'pressed' => $pressed,
            'ink' => $ink,
            'soft' => $soft,
            'soft_hover' => $softHover,
            'tint' => $tint,
            'border' => $border,
            'focus_ring' => $focusRing,
            'on_primary' => $onPrimary,
            'on_primary_hover' => $onPrimaryHover,
            'on_primary_pressed' => $onPrimaryPressed,
            'dark_rgb' => "{$dr}, {$dg}, {$db}",
            'dark_primary' => $darkBase,
            'dark_hover' => $darkHover,
            'dark_pressed' => $darkPressed,
            'dark_text' => $darkText,
            'dark_soft' => "rgba({$dr}, {$dg}, {$db}, 0.18)",
            'dark_soft_hover' => "rgba({$dr}, {$dg}, {$db}, 0.28)",
            'dark_tint' => "rgba({$dr}, {$dg}, {$db}, 0.11)",
            'dark_border' => "rgba({$dr}, {$dg}, {$db}, 0.36)",
            'dark_focus_ring' => $darkFocusRing,
            'dark_on_primary' => $darkOnPrimary,
            'dark_on_primary_hover' => $darkOnPrimaryHover,
            'dark_on_primary_pressed' => $darkOnPrimaryPressed,
        ];
    }

    /**
     * Render a minimal inline CSS variable block for <head> injection (zero FOUC).
     */
    public static function styleTag(?string $hex = null, ?string $fontKey = null): string
    {
        $p = self::palette($hex);
        $font = self::fontSpec($fontKey);

        $light = implode('', [
            "--brand-hex:{$p['hex']};",
            "--brand-rgb:{$p['rgb']};",
            "--color-primary:{$p['primary']};",
            "--color-primary-hover:{$p['hover']};",
            "--color-primary-pressed:{$p['pressed']};",
            "--color-primary-ink:{$p['ink']};",
            "--color-primary-soft:{$p['soft']};",
            "--color-primary-soft-hover:{$p['soft_hover']};",
            "--color-primary-tint:{$p['tint']};",
            "--color-primary-border:{$p['border']};",
            "--color-focus-ring:{$p['focus_ring']};",
            "--color-primary-dark-text:{$p['dark_text']};",
            "--color-on-primary:{$p['on_primary']};",
            "--color-on-primary-hover:{$p['on_primary_hover']};",
            "--color-on-primary-pressed:{$p['on_primary_pressed']};",
            "--font-sans-stack:{$font['sans']};",
            "--font-display-stack:{$font['display']};",
        ]);

        $dark = implode('', [
            "--brand-rgb:{$p['dark_rgb']};",
            "--color-primary:{$p['dark_primary']};",
            "--color-primary-hover:{$p['dark_hover']};",
            "--color-primary-pressed:{$p['dark_pressed']};",
            "--color-primary-ink:{$p['dark_text']};",
            "--color-primary-soft:{$p['dark_soft']};",
            "--color-primary-soft-hover:{$p['dark_soft_hover']};",
            "--color-primary-tint:{$p['dark_tint']};",
            "--color-primary-border:{$p['dark_border']};",
            "--color-primary-dark-text:{$p['dark_text']};",
            "--color-focus-ring:{$p['dark_focus_ring']};",
            "--color-on-primary:{$p['dark_on_primary']};",
            "--color-on-primary-hover:{$p['dark_on_primary_hover']};",
            "--color-on-primary-pressed:{$p['dark_on_primary_pressed']};",
        ]);

        return "<style id=\"brand-theme-vars\">:root{{$light}}html.dark{{$dark}}</style>";
    }
}
