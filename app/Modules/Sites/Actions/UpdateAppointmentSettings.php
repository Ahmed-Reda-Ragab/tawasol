<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Sites\DTOs\AppointmentSettings;
use App\Modules\Sites\Enums\HeaderAction;
use App\Modules\Sites\Exceptions\AppointmentsNotInPlan;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Sections\AppointmentSection;
use App\Modules\Sites\Services\SectionRegistry;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\DB;

/**
 * Turns a website's appointment requests on or off (P3-16) in websites.settings.appointments,
 * keeping the other settings. Turning them on needs the plan's appointments.requests feature,
 * adds a Book Appointment section when the website has none (just before the contact section,
 * else at the end) and, while the header still leads to the contact form, points it at the new
 * section. The public website shows the change with the next publish; while they are off
 * the endpoint refuses requests at once (AppointmentRequests).
 */
final class UpdateAppointmentSettings
{
    public function __construct(
        private readonly Entitlements $entitlements,
        private readonly CurrentWorkspace $current,
        private readonly SectionRegistry $sections,
        private readonly AddSection $addSection,
    ) {}

    /**
     * Whether a Book Appointment section was added.
     *
     * @throws AppointmentsNotInPlan when turning them on is not part of the plan
     */
    public function handle(Website $website, AppointmentSettings $settings): bool
    {
        $wasOn = AppointmentSettings::fromSettings($website->settings)->enabled;

        if ($settings->enabled && ! $wasOn && ! $this->entitlements->for($this->current->require())->allows('appointments.requests')) {
            throw AppointmentsNotInPlan::create();
        }

        return DB::transaction(function () use ($website, $settings, $wasOn): bool {
            $values = [...($website->settings ?? []), AppointmentSettings::SETTING => $settings->toArray()];

            if ($settings->enabled && ! $wasOn && HeaderAction::fromSettings($website->settings) === HeaderAction::Contact) {
                $values[HeaderAction::SETTING] = HeaderAction::BookAppointment->value;
            }

            $website->update(['settings' => $values]);

            return $settings->enabled && $this->addSectionIfMissing($website);
        });
    }

    private function addSectionIfMissing(Website $website): bool
    {
        $type = $this->sections->find(AppointmentSection::KEY);

        if ($type === null || $website->sections()->where('type', AppointmentSection::KEY)->exists()) {
            return false;
        }

        $sections = $website->sections()->orderBy('sort_order')->orderBy('id')->get()->values();
        $contact = $sections->search(static fn (PageSection $section): bool => $section->type === 'contact');
        $after = is_int($contact) && $contact > 0 ? $sections->get($contact - 1) : $sections->last();

        $this->addSection->handle($website, $type, $type->variants()[0], $after);

        return true;
    }
}
