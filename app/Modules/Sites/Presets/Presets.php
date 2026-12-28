<?php

declare(strict_types=1);

namespace App\Modules\Sites\Presets;

use App\Modules\Sites\DTOs\Preset;

/**
 * The presets offered when creating a website. Phase 1 has the Freelancer and Tech presets;
 * Consultant, Portfolio, CV and Custom arrive in Phase 2 (plan §5.1).
 */
final class Presets
{
    public const string FREELANCER = 'freelancer';

    public const string TECH = 'tech';

    /**
     * @return list<Preset>
     */
    public static function all(): array
    {
        return [
            new Preset(self::FREELANCER, 'minimal', ['hero', 'about', 'services', 'contact', 'social']),

            /*
             * IT services and software (P1-37) on the Tech theme. The features cards have no
             * heading, so they ride up over the split hero; the contact section leaves the menu
             * to the header's call-to-action, and the projects join it.
             */
            new Preset(
                self::TECH,
                'tech',
                ['hero', 'features', 'about', 'services', 'stats', 'portfolio', 'testimonials', 'logos', 'faq', 'cta', 'contact', 'social'],
                variants: [
                    'hero' => 'split',
                    'features' => 'cards',
                    'about' => 'image',
                    'services' => 'cards',
                    'stats' => 'band',
                    'portfolio' => 'grid',
                    'testimonials' => 'cards',
                    'logos' => 'row',
                    'faq' => 'accordion',
                    'cta' => 'band',
                    'contact' => 'form',
                    'social' => 'footer',
                ],
                settings: [
                    'about' => ['tone' => 'alt'],
                    'portfolio' => ['in_menu' => true],
                    'testimonials' => ['tone' => 'alt'],
                    'faq' => ['tone' => 'alt'],
                    'contact' => ['in_menu' => false],
                ],
            ),
        ];
    }
}
