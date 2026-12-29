<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Profile\Contracts\ProfileCollections;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\Forms\FormField;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\DTOs\Forms\VisitorField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\FormFieldType;

/**
 * «احجز موعدك»: an appointment request (P3-16, plan §7.3, form_type appointment). The visitor
 * picks a service, a day and a time preference (a part of the day, or a specific time), and
 * leaves a name, a phone number, an optional email and an optional note. The owner confirms
 * a final time from the dashboard; there is no availability engine yet.
 *
 * Built on the form framework (P1-39), so field settings and custom questions work here too;
 * the day and the phone are always asked. The day input knows the weekdays the owner's
 * locations are open (their working hours, P3-15): the browser blocks the others and the
 * endpoint refuses them (AppointmentRequests). The note's hint is the owner's own text; the
 * Doctor preset asks visitors not to include medical details.
 *
 * The section shows its form only while the website's appointments are on
 * (SiteContext::$appointments); otherwise a public page leaves it out, and the preview
 * says how to turn them on.
 */
final class AppointmentSection extends FormSectionType
{
    public const string KEY = 'appointment';

    /** ISO weekday => the day's key in profile.locations.days, Saturday first. */
    private const array WEEKDAYS = [6 => 'sat', 7 => 'sun', 1 => 'mon', 2 => 'tue', 3 => 'wed', 4 => 'thu', 5 => 'fri'];

    public function __construct(ServiceCatalog $catalog, private readonly ProfileCollections $collections)
    {
        parent::__construct($catalog);
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function formType(): string
    {
        return self::KEY;
    }

    public function standardFields(): array
    {
        return [
            VisitorField::service()->withDefaults(true, false),
            VisitorField::preferredDay()->labelled('forms.fields.appointment_day')->locked(),
            VisitorField::timePreference()->withDefaults(true, false),
            VisitorField::name(),
            VisitorField::phone()->locked(),
            VisitorField::email()->withDefaults(true, false),
            VisitorField::notes()->withDefaults(true, false),
            VisitorField::consent()->withDefaults(false, false),
        ];
    }

    public function variants(): array
    {
        return ['form', 'card'];
    }

    protected function ownFields(): array
    {
        return [
            new TextField('notes_hint', 'sections.fields.notes_hint', hint: 'sections.hints.notes_hint', maxLength: 200),
        ];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        return [
            ...parent::defaults($locale, $presetKey),
            'notes_hint' => (string) __('sections.defaults.appointment.notes_hint', [], $locale->value),
        ];
    }

    /**
     * The framework's form, with the specific time right after the time preference: asked
     * (and required) only when the visitor picks "a specific time".
     */
    public function schema(array $content, array $settings, array $locales, string $sectionId = ''): FormSchema
    {
        $schema = parent::schema($content, $settings, $locales, $sectionId);

        if ($schema->input(VisitorField::TIME_PREFERENCE)?->option(VisitorField::SPECIFIC_TIME) === null) {
            return $schema;
        }

        $labels = [];

        foreach ($locales as $locale) {
            $labels[$locale->value] = (string) __('forms.fields.preferred_time', [], $locale->value);
        }

        $time = new FormField(VisitorField::PREFERRED_TIME, FormFieldType::Time, false, $labels, [
            'nullable',
            'date_format:H:i',
            'required_if:'.VisitorField::TIME_PREFERENCE.','.VisitorField::SPECIFIC_TIME,
        ]);
        $fields = [];

        foreach ($schema->fields as $field) {
            $fields[] = $field;

            if ($field->key === VisitorField::TIME_PREFERENCE) {
                $fields[] = $time;
            }
        }

        return new FormSchema($schema->formType, $schema->sectionId, $schema->locales, $fields, $schema->questions, $schema->submitLabels, $schema->successMessages, $schema->afterSubmit);
    }

    /**
     * Whether appointments are on, the weekdays a visitor may pick (null: every day, when no
     * location publishes hours), and the hints under the day and the note.
     *
     * @return array{appointmentsOn: bool, openDays: list<int>|null, closedMessage: string, hints: array<string, string>}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $language = $site->locale->value;
        $openDays = $this->collections->openWeekdays();
        $notesHint = is_string($content['notes_hint'] ?? null) ? trim($content['notes_hint']) : '';

        return [
            'appointmentsOn' => $site->appointments,
            'openDays' => $openDays,
            'closedMessage' => (string) __('site.appointment.closed_day', [], $language),
            'hints' => array_filter([
                VisitorField::PREFERRED_DAY => $openDays === null ? '' : (string) __('site.appointment.open_days', ['days' => self::dayNames($openDays, $site->locale)], $language),
                VisitorField::NOTES => $notesHint,
            ], static fn (string $hint): bool => $hint !== ''),
        ];
    }

    /**
     * The name of an ISO weekday in the language.
     */
    public static function dayName(int $isoDay, Locale $locale): string
    {
        return (string) __('profile.locations.days.'.(self::WEEKDAYS[$isoDay] ?? 'sat'), [], $locale->value);
    }

    /**
     * The days' names, Saturday first, joined for a sentence.
     *
     * @param  list<int>  $isoDays
     */
    private static function dayNames(array $isoDays, Locale $locale): string
    {
        $names = [];

        foreach (array_keys(self::WEEKDAYS) as $isoDay) {
            if (in_array($isoDay, $isoDays, true)) {
                $names[] = self::dayName($isoDay, $locale);
            }
        }

        return implode((string) __('site.appointment.separator', [], $locale->value), $names);
    }
}
