<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\DTOs\Preset;
use App\Modules\Sites\Enums\HeaderAction;
use App\Modules\Sites\Enums\SectionTone;
use App\Modules\Sites\Sections\AppointmentSection;
use InvalidArgumentException;

/**
 * The presets a new website can start from, defined in code (plan §5.1).
 */
final class PresetRegistry
{
    /** @var array<string, Preset> */
    private array $presets = [];

    public function __construct(private readonly SectionRegistry $sections) {}

    /**
     * @throws InvalidArgumentException when the key is taken, a section type is unknown, a
     *                                  layout or setting does not fit its section, or a Book
     *                                  Appointment section or button comes without appointment
     *                                  requests on
     */
    public function register(Preset $preset): void
    {
        if (isset($this->presets[$preset->key])) {
            throw new InvalidArgumentException("Preset [{$preset->key}] is already registered.");
        }

        foreach ($preset->sections as $type) {
            if ($this->sections->find($type) === null) {
                throw new InvalidArgumentException("Preset [{$preset->key}] uses the unknown section type [{$type}].");
            }
        }

        foreach ($preset->variants as $type => $variant) {
            $sectionType = in_array($type, $preset->sections, true) ? $this->sections->find($type) : null;

            if ($sectionType === null || ! in_array($variant, $sectionType->variants(), true)) {
                throw new InvalidArgumentException("Preset [{$preset->key}] gives its section [{$type}] the unknown layout [{$variant}].");
            }
        }

        foreach ($preset->settings as $type => $settings) {
            if (! in_array($type, $preset->sections, true) || ! self::validSettings($settings)) {
                throw new InvalidArgumentException("Preset [{$preset->key}] gives its section [{$type}] settings it cannot have.");
            }
        }

        if ($preset->readyForm !== null && ! in_array('service_request', $preset->sections, true)) {
            throw new InvalidArgumentException("Preset [{$preset->key}] has ready-made questions without a service request section.");
        }

        $appointments = $preset->appointments->enabled ?? false;

        if (! $appointments && (in_array(AppointmentSection::KEY, $preset->sections, true) || $preset->headerAction === HeaderAction::BookAppointment)) {
            throw new InvalidArgumentException("Preset [{$preset->key}] books appointments without turning appointment requests on.");
        }

        $this->presets[$preset->key] = $preset;
    }

    public function find(string $key): ?Preset
    {
        return $this->presets[$key] ?? null;
    }

    /**
     * @return array<string, Preset>
     */
    public function all(): array
    {
        return $this->presets;
    }

    /**
     * Only Preset::SETTINGS: a tone that exists and a true or false in_menu.
     *
     * @param  array<mixed>  $settings
     */
    private static function validSettings(array $settings): bool
    {
        $unknown = array_diff(array_map(strval(...), array_keys($settings)), Preset::SETTINGS);
        $tone = $settings['tone'] ?? SectionTone::Default->value;

        return $unknown === []
            && is_string($tone) && SectionTone::tryFrom($tone) !== null
            && is_bool($settings['in_menu'] ?? false);
    }
}
