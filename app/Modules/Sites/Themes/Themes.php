<?php

declare(strict_types=1);

namespace App\Modules\Sites\Themes;

use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Enums\FooterLayout;

/**
 * The themes a website can use (plan §5.2). Each needs:
 *
 * - a layout in resources/views/sites/themes/{key}, plus a view for each section variant it
 *   restyles (sections/{type}/{variant}); every other variant uses the shared view in
 *   resources/views/sites/sections;
 * - its CSS entry in vite.config.js, which imports ./_section.css and scans the shared views;
 * - its name in lang/{locale}/themes.php.
 *
 * For the style panel (P1-08) each theme also declares:
 *
 * - palettes: 3 or 4 curated alternatives to its own colours, each a full set of
 *   Theme::COLOR_TOKENS that passes AA for ink on bg and on-primary on primary (ThemeStyleTest),
 *   named in lang/{locale}/themes.php under {key}.palettes.{slug};
 * - fontPairs: usually FONT_PAIRS, the pairs every theme offers;
 * - radii: the rem value of sharp, soft and round; its own radius should be one of them.
 *
 * And its page chrome (P2-08), which the owner can change too: the header arrangement
 * (start unless given), whether the header sticks (yes unless given), the footer (simple
 * unless given) and the button style (solid).
 *
 * A theme marked premium: true (or ->withPremium()) is offered only to plans with the
 * templates.premium feature (P4-04). None is premium yet: the founder decides which.
 */
final class Themes
{
    public const string DEFAULT = 'minimal';

    /**
     * The fonts bundled through the Bunny aliases in vite.config.js, by alias, with the
     * family name the style panel shows. Each one has Arabic and Latin glyphs.
     *
     * @var array<string, string>
     */
    public const array FONTS = [
        'ibm-plex-sans-arabic' => 'IBM Plex Sans Arabic',
        'readex-pro' => 'Readex Pro',
        'tajawal' => 'Tajawal',
        'cairo' => 'Cairo',
        'amiri' => 'Amiri',
    ];

    /**
     * The heading and body fonts an owner can pick in the style panel, by slug.
     *
     * @var array<string, array{heading: string, body: string}>
     */
    public const array FONT_PAIRS = [
        'plex' => ['heading' => 'ibm-plex-sans-arabic', 'body' => 'ibm-plex-sans-arabic'],
        'readex' => ['heading' => 'readex-pro', 'body' => 'readex-pro'],
        'tajawal' => ['heading' => 'tajawal', 'body' => 'tajawal'],
        'cairo' => ['heading' => 'cairo', 'body' => 'cairo'],
        'readex-plex' => ['heading' => 'readex-pro', 'body' => 'ibm-plex-sans-arabic'],
        'amiri-plex' => ['heading' => 'amiri', 'body' => 'ibm-plex-sans-arabic'],
    ];

    /**
     * @return list<Theme>
     */
    public static function all(): array
    {
        return [
            new Theme('minimal', [
                'primary' => '#0f766e', 'on-primary' => '#ffffff', 'accent' => '#d97706',
                'bg' => '#ffffff', 'surface' => '#f6f5f3', 'ink' => '#1c1917', 'muted' => '#6b6560', 'line' => '#e7e5e4',
            ], ['heading' => 'ibm-plex-sans-arabic', 'body' => 'ibm-plex-sans-arabic'], '0.75rem', palettes: [
                'ocean' => [
                    'primary' => '#1d4ed8', 'on-primary' => '#ffffff', 'accent' => '#0891b2',
                    'bg' => '#ffffff', 'surface' => '#f3f6fb', 'ink' => '#0f172a', 'muted' => '#5b6474', 'line' => '#e2e8f0',
                ],
                'forest' => [
                    'primary' => '#166534', 'on-primary' => '#ffffff', 'accent' => '#b45309',
                    'bg' => '#fbfaf7', 'surface' => '#f2f0e9', 'ink' => '#1a1d17', 'muted' => '#5f6459', 'line' => '#e5e2d8',
                ],
                'plum' => [
                    'primary' => '#6b21a8', 'on-primary' => '#ffffff', 'accent' => '#db2777',
                    'bg' => '#ffffff', 'surface' => '#f8f4fc', 'ink' => '#1e1b2e', 'muted' => '#655f73', 'line' => '#ece6f3',
                ],
            ], fontPairs: self::FONT_PAIRS, radii: ['sharp' => '0.25rem', 'soft' => '0.75rem', 'round' => '1.5rem']),

            new Theme('modern', [
                'primary' => '#8457ea', 'on-primary' => '#ffffff', 'accent' => '#22d3ee',
                'bg' => '#09090f', 'surface' => '#14141f', 'ink' => '#f4f4f8', 'muted' => '#a1a1b5', 'line' => '#27273a',
            ], ['heading' => 'readex-pro', 'body' => 'readex-pro'], '1.5rem', palettes: [
                'lavender' => [
                    'primary' => '#a78bfa', 'on-primary' => '#0b0b12', 'accent' => '#22d3ee',
                    'bg' => '#09090f', 'surface' => '#14141f', 'ink' => '#f4f4f8', 'muted' => '#a1a1b5', 'line' => '#27273a',
                ],
                'emerald' => [
                    'primary' => '#34d399', 'on-primary' => '#04160f', 'accent' => '#a3e635',
                    'bg' => '#07100d', 'surface' => '#0f1a16', 'ink' => '#ecfdf5', 'muted' => '#9fb8ad', 'line' => '#1f2d28',
                ],
                'sunset' => [
                    'primary' => '#fb923c', 'on-primary' => '#1a0b02', 'accent' => '#f472b6',
                    'bg' => '#0f0a0a', 'surface' => '#1a1212', 'ink' => '#fbf3ee', 'muted' => '#b9a8a0', 'line' => '#2e2220',
                ],
            ], fontPairs: self::FONT_PAIRS, radii: ['sharp' => '0.375rem', 'soft' => '0.875rem', 'round' => '1.5rem']),

            new Theme('executive', [
                'primary' => '#1e3a5f', 'on-primary' => '#ffffff', 'accent' => '#a8843f',
                'bg' => '#fbf8f3', 'surface' => '#ffffff', 'ink' => '#1f2933', 'muted' => '#66707a', 'line' => '#e6dfd2',
            ], ['heading' => 'amiri', 'body' => 'ibm-plex-sans-arabic'], '0.25rem', palettes: [
                'burgundy' => [
                    'primary' => '#7f1d1d', 'on-primary' => '#ffffff', 'accent' => '#a8843f',
                    'bg' => '#fbf8f5', 'surface' => '#ffffff', 'ink' => '#2a1f1f', 'muted' => '#6a5f5f', 'line' => '#eadfd6',
                ],
                'forest' => [
                    'primary' => '#14532d', 'on-primary' => '#ffffff', 'accent' => '#a16207',
                    'bg' => '#f8f8f3', 'surface' => '#ffffff', 'ink' => '#1c2620', 'muted' => '#5c675f', 'line' => '#e1e3d8',
                ],
                'charcoal' => [
                    'primary' => '#1f2937', 'on-primary' => '#ffffff', 'accent' => '#a07a3f',
                    'bg' => '#fafaf9', 'surface' => '#ffffff', 'ink' => '#111827', 'muted' => '#5c6370', 'line' => '#e5e5e3',
                ],
            ], fontPairs: self::FONT_PAIRS, radii: ['sharp' => '0.25rem', 'soft' => '0.625rem', 'round' => '1.25rem'], stickyHeader: false),

            new Theme('vcard', [
                'primary' => '#2563eb', 'on-primary' => '#ffffff', 'accent' => '#d96413',
                'bg' => '#e9eef6', 'surface' => '#ffffff', 'ink' => '#0f172a', 'muted' => '#5d6b81', 'line' => '#e2e8f0',
            ], ['heading' => 'tajawal', 'body' => 'tajawal'], '1.25rem', palettes: [
                'teal' => [
                    'primary' => '#0f766e', 'on-primary' => '#ffffff', 'accent' => '#c2410c',
                    'bg' => '#e8f1ef', 'surface' => '#ffffff', 'ink' => '#0f1f1d', 'muted' => '#4b5d5a', 'line' => '#d6e3e0',
                ],
                'violet' => [
                    'primary' => '#6d28d9', 'on-primary' => '#ffffff', 'accent' => '#db2777',
                    'bg' => '#efedf7', 'surface' => '#ffffff', 'ink' => '#1b1530', 'muted' => '#5a546e', 'line' => '#e2deee',
                ],
                'rose' => [
                    'primary' => '#be123c', 'on-primary' => '#ffffff', 'accent' => '#0e7490',
                    'bg' => '#f7eeee', 'surface' => '#ffffff', 'ink' => '#2a1215', 'muted' => '#69525a', 'line' => '#eedcdf',
                ],
            ], fontPairs: self::FONT_PAIRS, radii: ['sharp' => '0.375rem', 'soft' => '0.75rem', 'round' => '1.25rem'], stickyHeader: false),

            /*
             * A light page whose signature blocks (hero, stats band, header bar, footer) are drawn
             * in the ink colour, a deep navy (the tech-night class in resources/css/sites/tech.css).
             * So ink must also work as a background: the page colour on it, and the primary beside it.
             */
            new Theme('tech', [
                'primary' => '#1f63e6', 'on-primary' => '#ffffff', 'accent' => '#0a8fb0',
                'bg' => '#ffffff', 'surface' => '#f0f5fb', 'ink' => '#0a1a38', 'muted' => '#4b5a75', 'line' => '#d9e2ee',
            ], ['heading' => 'readex-pro', 'body' => 'ibm-plex-sans-arabic'], '0.5rem', palettes: [
                'midnight' => [
                    'primary' => '#7438e0', 'on-primary' => '#ffffff', 'accent' => '#0e7490',
                    'bg' => '#ffffff', 'surface' => '#f5f3fc', 'ink' => '#17123a', 'muted' => '#575270', 'line' => '#e4e0f2',
                ],
                'slate' => [
                    'primary' => '#0f766e', 'on-primary' => '#ffffff', 'accent' => '#0284c7',
                    'bg' => '#ffffff', 'surface' => '#f0f6f6', 'ink' => '#0f1f26', 'muted' => '#4b5d63', 'line' => '#d9e5e6',
                ],
                'graphite' => [
                    'primary' => '#c2410c', 'on-primary' => '#ffffff', 'accent' => '#d97706',
                    'bg' => '#ffffff', 'surface' => '#f4f4f5', 'ink' => '#18181b', 'muted' => '#52525b', 'line' => '#e4e4e7',
                ],
            ], fontPairs: self::FONT_PAIRS, radii: ['sharp' => '0.125rem', 'soft' => '0.5rem', 'round' => '1rem'], footer: FooterLayout::Columns),
        ];
    }
}
