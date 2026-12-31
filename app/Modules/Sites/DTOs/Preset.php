<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

use App\Enums\Locale;
use App\Modules\Sites\Contracts\SectionType;
use App\Modules\Sites\Enums\HeaderAction;
use App\Modules\Sites\Enums\ReadyForm;

/**
 * A starting configuration for a new website (plan §5.1): the suggested theme, the home
 * page sections in order, and for each section type the layout and settings it starts with.
 * Its name, description and demo copy live in lang/{locale}/presets.php under its key.
 *
 * A preset can also start the website with appointment requests on (P3-17), for a health
 * website with only the name and the requested time in alerts, and with a header button
 * of its choice.
 *
 * Its service request can start with ready-made questions (S28).
 *
 * PresetRegistry checks the variants and settings when the preset is registered.
 */
final readonly class Preset
{
    /**
     * The settings a preset may start a section with.
     */
    public const array SETTINGS = ['tone', 'in_menu'];

    /**
     * @param  list<string>  $sections  section type keys, top to bottom
     * @param  array<string, string>  $variants  the layout a section type starts with, by type key; a type
     *                                           not listed starts with its first variant
     * @param  array<string, array{tone?: string, in_menu?: bool}>  $settings  the settings a section type
     *                                                                         starts with, by type key
     * @param  AppointmentSettings|null  $appointments  the website's appointment requests, or null for off
     * @param  HeaderAction|null  $headerAction  the header's main button, or null for the contact section
     * @param  ReadyForm|null  $readyForm  the questions its service request starts with, or null for none
     */
    public function __construct(
        public string $key,
        public string $template,
        public array $sections,
        public array $variants = [],
        public array $settings = [],
        public ?AppointmentSettings $appointments = null,
        public ?HeaderAction $headerAction = null,
        public ?ReadyForm $readyForm = null,
    ) {}

    public function name(?Locale $locale = null): string
    {
        return __("presets.{$this->key}.name", [], $locale?->value);
    }

    public function description(?Locale $locale = null): string
    {
        return __("presets.{$this->key}.description", [], $locale?->value);
    }

    /**
     * A new section's content in one language: the type's defaults with this preset's demo copy on top.
     *
     * @return array<string, mixed>
     */
    public function content(SectionType $type, Locale $locale): array
    {
        $demo = __("presets.{$this->key}.sections.{$type->key()}", [], $locale->value);

        return [...$type->defaults($locale, $this->key), ...(is_array($demo) ? $demo : [])];
    }

    /**
     * The layout a new section of this type starts with: the preset's choice when the type
     * has it, else the type's first variant.
     */
    public function variant(SectionType $type): string
    {
        $variant = $this->variants[$type->key()] ?? null;

        return is_string($variant) && in_array($variant, $type->variants(), true) ? $variant : $type->variants()[0];
    }

    /**
     * The website settings a new website starts with, or null for none. Appointment requests
     * stay off when the plan does not include them, and then so does a "Book appointment"
     * header button (HeaderAction::fromSettings reads it as contact).
     *
     * @return array<string, mixed>|null
     */
    public function websiteSettings(bool $appointmentsAllowed = true): ?array
    {
        $settings = [];

        if ($this->appointments !== null) {
            $settings[AppointmentSettings::SETTING] = (new AppointmentSettings(
                $this->appointments->enabled && $appointmentsAllowed,
                $this->appointments->sensitive,
            ))->toArray();
        }

        if ($this->headerAction !== null) {
            $settings[HeaderAction::SETTING] = $this->headerAction->value;
        }

        return $settings === [] ? null : $settings;
    }

    /**
     * The settings a new section of this type starts with, or null for none.
     *
     * @return array{tone?: string, in_menu?: bool}|null
     */
    public function settingsFor(SectionType $type): ?array
    {
        $settings = $this->settings[$type->key()] ?? [];

        return $settings === [] ? null : $settings;
    }
}
