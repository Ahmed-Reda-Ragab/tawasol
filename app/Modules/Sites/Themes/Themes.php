<?php

declare(strict_types=1);

namespace App\Modules\Sites\Themes;

use App\Modules\Sites\DTOs\Theme;

/**
 * The themes a website can use (plan §5.2). Each needs:
 *
 * - a layout in resources/views/sites/themes/{key}, plus a view for each section variant it
 *   restyles (sections/{type}/{variant}); every other variant uses the shared view in
 *   resources/views/sites/sections;
 * - its CSS entry in vite.config.js, which imports ./_section.css and scans the shared views;
 * - its name in lang/{locale}/themes.php.
 */
final class Themes
{
    public const string DEFAULT = 'minimal';

    /**
     * @return list<Theme>
     */
    public static function all(): array
    {
        return [
            new Theme('minimal', [
                'primary' => '#0f766e', 'on-primary' => '#ffffff', 'accent' => '#d97706',
                'bg' => '#ffffff', 'surface' => '#f6f5f3', 'ink' => '#1c1917', 'muted' => '#6b6560', 'line' => '#e7e5e4',
            ], ['heading' => 'ibm-plex-sans-arabic', 'body' => 'ibm-plex-sans-arabic'], '0.75rem'),

            new Theme('modern', [
                'primary' => '#8b5cf6', 'on-primary' => '#ffffff', 'accent' => '#22d3ee',
                'bg' => '#09090f', 'surface' => '#14141f', 'ink' => '#f4f4f8', 'muted' => '#a1a1b5', 'line' => '#27273a',
            ], ['heading' => 'readex-pro', 'body' => 'readex-pro'], '1.5rem'),

            new Theme('executive', [
                'primary' => '#1e3a5f', 'on-primary' => '#ffffff', 'accent' => '#a8843f',
                'bg' => '#fbf8f3', 'surface' => '#ffffff', 'ink' => '#1f2933', 'muted' => '#66707a', 'line' => '#e6dfd2',
            ], ['heading' => 'amiri', 'body' => 'ibm-plex-sans-arabic'], '0.25rem'),

            new Theme('vcard', [
                'primary' => '#2563eb', 'on-primary' => '#ffffff', 'accent' => '#f97316',
                'bg' => '#e9eef6', 'surface' => '#ffffff', 'ink' => '#0f172a', 'muted' => '#64748b', 'line' => '#e2e8f0',
            ], ['heading' => 'tajawal', 'body' => 'tajawal'], '1.25rem'),
        ];
    }
}
