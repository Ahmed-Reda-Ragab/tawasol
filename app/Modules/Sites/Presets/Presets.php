<?php

declare(strict_types=1);

namespace App\Modules\Sites\Presets;

use App\Modules\Sites\DTOs\AppointmentSettings;
use App\Modules\Sites\DTOs\Preset;
use App\Modules\Sites\Enums\HeaderAction;
use App\Modules\Sites\Enums\ReadyForm;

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

    public const string DESIGNER = 'designer';

    public const string PHOTOGRAPHER = 'photographer';

    public const string VIDEO_EDITOR = 'video_editor';

    public const string CV = 'cv';

    public const string TECH = 'tech';

    public const string DOCTOR = 'doctor';

    public const string LAWYER = 'lawyer';

    public const string ACCOUNTANT = 'accountant';

    public const string BLANK = 'blank';

    /**
     * @return list<Preset>
     */
    public static function all(): array
    {
        return [
            new Preset(self::FREELANCER, 'minimal', ['hero', 'about', 'services', 'contact', 'social']),

            /*
             * Advisers and coaches (P2-11). The process section tells how the work goes, step
             * by step; the consultation request joins the menu.
             */
            new Preset(
                self::CONSULTANT,
                'minimal',
                ['hero', 'about', 'services', 'process', 'testimonials', 'faq', 'consultation', 'contact'],
                variants: [
                    'hero' => 'centered',
                    'about' => 'text',
                    'services' => 'cards',
                    'process' => 'steps',
                    'testimonials' => 'cards',
                    'faq' => 'accordion',
                    'consultation' => 'card',
                    'contact' => 'split',
                ],
                settings: [
                    'process' => ['tone' => 'alt'],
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
             * Doctors and clinics (P3-17), with conservative defaults: no testimonials and no
             * prices. Appointment requests start on, marked as a health website, so alerts carry
             * only the visitor's name and the requested time; the request form has no symptoms
             * field, and its notes hint asks visitors to leave medical details out (plan §7.3, §13).
             */
            new Preset(
                self::DOCTOR,
                'minimal',
                ['hero', 'about', 'services', 'appointment', 'locations', 'faq', 'contact', 'social'],
                variants: [
                    'hero' => 'centered',
                    'about' => 'text',
                    'services' => 'cards',
                    'appointment' => 'form',
                    'locations' => 'cards',
                    'faq' => 'accordion',
                    'contact' => 'split',
                ],
                settings: [
                    'services' => ['tone' => 'alt'],
                    'appointment' => ['in_menu' => true],
                    'locations' => ['tone' => 'alt', 'in_menu' => true],
                ],
                appointments: new AppointmentSettings(enabled: true, sensitive: true),
                headerAction: HeaderAction::BookAppointment,
            ),

            /*
             * Lawyers and law firms (P3-17) on the Executive theme: practice areas, how the work
             * goes and consultation appointments. No testimonials, no prices and no promised outcomes.
             */
            new Preset(
                self::LAWYER,
                'executive',
                ['hero', 'about', 'services', 'process', 'faq', 'appointment', 'locations', 'contact', 'social'],
                variants: [
                    'hero' => 'centered',
                    'about' => 'text',
                    'services' => 'cards',
                    'process' => 'steps',
                    'faq' => 'accordion',
                    'appointment' => 'card',
                    'locations' => 'list',
                    'contact' => 'split',
                ],
                settings: [
                    'process' => ['tone' => 'alt'],
                    'appointment' => ['in_menu' => true],
                    'locations' => ['tone' => 'alt', 'in_menu' => true],
                ],
                appointments: new AppointmentSettings(enabled: true),
                headerAction: HeaderAction::BookAppointment,
            ),

            /*
             * Accountants and accounting firms (P3-17) on the Executive theme: services, the way of
             * working and meeting requests. No testimonials and no prices.
             */
            new Preset(
                self::ACCOUNTANT,
                'executive',
                ['hero', 'about', 'services', 'features', 'process', 'faq', 'appointment', 'locations', 'contact', 'social'],
                variants: [
                    'hero' => 'centered',
                    'about' => 'text',
                    'services' => 'icons',
                    'features' => 'cards',
                    'process' => 'cards',
                    'faq' => 'columns',
                    'appointment' => 'form',
                    'locations' => 'cards',
                    'contact' => 'form',
                ],
                settings: [
                    'features' => ['tone' => 'alt'],
                    'faq' => ['tone' => 'alt'],
                    'appointment' => ['in_menu' => true],
                    'locations' => ['in_menu' => true],
                ],
                appointments: new AppointmentSettings(enabled: true),
                headerAction: HeaderAction::BookAppointment,
            ),

            /*
             * The creative trades (S28): the work first, then the services and a request form that
             * already asks what the job needs. Case studies come from the profile's projects, and
             * photos from the website's library: both stay off the public page until there are some.
             */
            new Preset(
                self::DESIGNER,
                'modern',
                ['hero', 'portfolio', 'services', 'projects', 'process', 'service_request', 'contact', 'social'],
                variants: [
                    'hero' => 'split',
                    'portfolio' => 'grid',
                    'projects' => 'list',
                    'service_request' => 'steps',
                    'contact' => 'split',
                ],
                settings: [
                    'portfolio' => ['in_menu' => true],
                    'services' => ['tone' => 'alt'],
                    'process' => ['tone' => 'alt'],
                    'service_request' => ['in_menu' => true],
                ],
                headerAction: HeaderAction::ServiceRequest,
                readyForm: ReadyForm::Logo,
            ),

            new Preset(
                self::PHOTOGRAPHER,
                'minimal',
                ['hero', 'gallery', 'portfolio', 'services', 'service_request', 'faq', 'contact', 'social'],
                variants: [
                    'hero' => 'cover',
                    'gallery' => 'masonry',
                    'portfolio' => 'grid',
                    'contact' => 'split',
                ],
                settings: [
                    'portfolio' => ['in_menu' => true],
                    'services' => ['tone' => 'alt'],
                    'service_request' => ['in_menu' => true],
                    'faq' => ['tone' => 'alt'],
                ],
                headerAction: HeaderAction::ServiceRequest,
                readyForm: ReadyForm::PhotoSession,
            ),

            new Preset(
                self::VIDEO_EDITOR,
                'tech',
                ['hero', 'portfolio', 'services', 'process', 'service_request', 'faq', 'contact', 'social'],
                variants: [
                    'hero' => 'centered',
                    'portfolio' => 'grid',
                    'process' => 'cards',
                    'service_request' => 'steps',
                ],
                settings: [
                    'portfolio' => ['in_menu' => true],
                    'services' => ['tone' => 'alt'],
                    'service_request' => ['tone' => 'alt', 'in_menu' => true],
                ],
                headerAction: HeaderAction::ServiceRequest,
                readyForm: ReadyForm::Video,
            ),

            /*
             * Only an opening and a way to get in touch (P2-11), for an owner who builds the rest.
             */
            new Preset(self::BLANK, 'minimal', ['hero', 'contact']),
        ];
    }
}
