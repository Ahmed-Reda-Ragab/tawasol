<?php

declare(strict_types=1);

namespace App\Modules\Sites\Presets;

use App\Modules\Sites\DTOs\Preset;

/**
 * The presets offered when creating a website, in the order the create screen and the
 * onboarding wizard show them (plan §5.1, P1-37, P2-11). Blank comes last: it is the
 * starting point for an owner who wants to add every section themselves.
 */
final class Presets
{
    public const string FREELANCER = 'freelancer';

    public const string CONSULTANT = 'consultant';

    public const string PORTFOLIO = 'portfolio';

    public const string CV = 'cv';

    public const string TECH = 'tech';

    public const string BLANK = 'blank';

    /**
     * @return list<Preset>
     */
    public static function all(): array
    {
        return [
            new Preset(self::FREELANCER, 'minimal', ['hero', 'about', 'services', 'contact', 'social']),

            /*
             * Advisers and coaches (P2-11). The features cards tell how the work goes, step by
             * step, until a process section exists; the consultation request joins the menu.
             */
            new Preset(
                self::CONSULTANT,
                'minimal',
                ['hero', 'about', 'services', 'features', 'testimonials', 'faq', 'consultation', 'contact'],
                variants: [
                    'hero' => 'centered',
                    'about' => 'text',
                    'services' => 'cards',
                    'features' => 'icons',
                    'testimonials' => 'cards',
                    'faq' => 'accordion',
                    'consultation' => 'card',
                    'contact' => 'split',
                ],
                settings: [
                    'features' => ['tone' => 'alt'],
                    'testimonials' => ['tone' => 'alt'],
                    'consultation' => ['in_menu' => true],
                ],
            ),

            /*
             * Designers, photographers and creators (P2-11): the work first, on the Modern theme.
             */
            new Preset(
                self::PORTFOLIO,
                'modern',
                ['hero', 'portfolio', 'about', 'testimonials', 'contact'],
                variants: [
                    'hero' => 'centered',
                    'portfolio' => 'grid',
                    'about' => 'text',
                    'testimonials' => 'carousel',
                    'contact' => 'form',
                ],
                settings: [
                    'portfolio' => ['in_menu' => true],
                    'testimonials' => ['tone' => 'alt'],
                ],
            ),

            /*
             * A CV on the vCard theme (P2-11): the profile lists, read live from the profile, each
             * in its own tab. A list with no items yet stays off the public page.
             */
            new Preset(
                self::CV,
                'vcard',
                ['hero', 'about', 'experience', 'education', 'skills', 'projects', 'certifications', 'contact'],
                variants: [
                    'hero' => 'centered',
                    'about' => 'text',
                    'experience' => 'timeline',
                    'education' => 'timeline',
                    'skills' => 'chips',
                    'projects' => 'grid',
                    'certifications' => 'list',
                    'contact' => 'form',
                ],
                settings: [
                    'experience' => ['in_menu' => true],
                    'education' => ['in_menu' => true],
                    'skills' => ['in_menu' => true],
                    'projects' => ['in_menu' => true],
                    'certifications' => ['in_menu' => true],
                ],
            ),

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

            /*
             * Only an opening and a way to get in touch (P2-11), for an owner who builds the rest.
             */
            new Preset(self::BLANK, 'minimal', ['hero', 'contact']),
        ];
    }
}
