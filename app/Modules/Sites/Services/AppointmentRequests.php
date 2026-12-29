<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Crm\DTOs\IntakeAppointment;
use App\Modules\Profile\Contracts\ProfileCollections;
use App\Modules\Sites\DTOs\AppointmentSettings;
use App\Modules\Sites\DTOs\Forms\VisitorField;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Sections\AppointmentSection;
use App\Support\Phone\PhoneNumber;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceContext;
use App\Support\Tenancy\WorkspaceResolver;
use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * The endpoint's checks for an appointment request (P3-16, plan §7.3), after the form's
 * own rules have passed (ReceiveSiteForm):
 *
 * - accepting(): appointments are on in the published settings and still on in the live
 *   ones, so turning them off refuses requests at once, before the next publish.
 * - problems(): the phone must read as a real number (E.164, with the CRM's region), and
 *   the day must fall on a weekday one of the owner's locations is open (their working
 *   hours, read live). With no published hours every day is accepted.
 * - details(): what the CRM stores with the lead, in the workspace's time zone, with the
 *   website's health-information setting.
 */
final class AppointmentRequests
{
    public function __construct(
        private readonly ProfileCollections $collections,
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceResolver $workspaces,
    ) {}

    /**
     * @param  array<string, mixed>  $snapshot  the website's published snapshot
     */
    public function accepting(Website $website, array $snapshot): bool
    {
        return AppointmentSettings::fromSettings($snapshot['settings'] ?? null)->enabled
            && AppointmentSettings::fromSettings($website->settings)->enabled;
    }

    /**
     * The errors to show under the inputs, in the visitor's language; empty when it may go through.
     *
     * @param  array<string, mixed>  $values  the validated input
     * @return array<string, list<string>>
     */
    public function problems(Website $website, array $values, Locale $locale): array
    {
        $errors = [];
        $phone = is_string($values[VisitorField::PHONE] ?? null) ? $values[VisitorField::PHONE] : null;

        if (PhoneNumber::toE164($phone, (string) config('crm.phone_region', 'EG')) === null) {
            $errors[VisitorField::PHONE] = [(string) __('forms.errors.phone_invalid', [], $locale->value)];
        }

        $day = $this->day($values);
        $openDays = $day === null ? null : $this->inWorkspace($website, fn (): ?array => $this->collections->openWeekdays());

        if ($day !== null && $openDays !== null && ! in_array($day->isoWeekday(), $openDays, true)) {
            $errors[VisitorField::PREFERRED_DAY] = [(string) __('forms.errors.closed_day', ['day' => AppointmentSection::dayName($day->isoWeekday(), $locale)], $locale->value)];
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $values  the validated input
     */
    public function details(Website $website, array $values): ?IntakeAppointment
    {
        $day = $this->day($values);

        if ($day === null) {
            return null;
        }

        $preference = $this->text($values, VisitorField::TIME_PREFERENCE);
        $time = $preference === VisitorField::SPECIFIC_TIME ? $this->text($values, VisitorField::PREFERRED_TIME) : null;

        return new IntakeAppointment(
            preferredDate: $day->toDateString(),
            timePreference: in_array($preference, IntakeAppointment::TIME_PREFERENCES, true) ? $preference : null,
            preferredTime: $time,
            notes: $this->text($values, VisitorField::NOTES),
            timezone: $this->workspace($website)->timezone,
            sensitive: AppointmentSettings::fromSettings($website->settings)->sensitive,
        );
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function day(array $values): ?CarbonImmutable
    {
        $value = $this->text($values, VisitorField::PREFERRED_DAY);

        if ($value === null || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) !== 1) {
            return null;
        }

        $day = CarbonImmutable::createFromFormat('!Y-m-d', $value);

        return $day instanceof CarbonImmutable && $day->toDateString() === $value ? $day : null;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function text(array $values, string $key): ?string
    {
        $value = $values[$key] ?? null;

        return is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;
    }

    /**
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    private function inWorkspace(Website $website, callable $callback): mixed
    {
        return $this->current->runAs($this->workspace($website), $callback(...));
    }

    private function workspace(Website $website): WorkspaceContext
    {
        return $this->workspaces->find($website->workspace_id)
            ?? throw new RuntimeException('The workspace of a published website is gone.');
    }
}
