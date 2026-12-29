<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Crm\Models;

use App\Modules\Crm\Enums\AppointmentStatus;
use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\LeadOrigin;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * A morning appointment requested for next Saturday, with its lead (origin appointment) and
 * contact. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    /** @var class-string<Appointment> */
    protected $model = Appointment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory()->state(['origin' => LeadOrigin::Appointment, 'form_type' => FormType::Appointment, 'message' => null]),
            'contact_id' => static fn (array $attributes): string => Lead::query()->findOrFail($attributes['lead_id'])->contact_id,
            'website_id' => static fn (array $attributes): ?string => Lead::query()->findOrFail($attributes['lead_id'])->website_id,
            'status' => AppointmentStatus::Requested,
            'preferred_date' => now()->next('Saturday')->toDateString(),
            'time_preference' => 'morning',
            'preferred_time' => null,
            'notes' => 'Please call before you come.',
            'sensitive' => false,
            'locale' => 'ar',
            'timezone' => 'Africa/Cairo',
        ];
    }

    /**
     * Confirmed for the given local time (Y-m-d H:i in Africa/Cairo), for 30 minutes.
     */
    public function confirmedFor(string $localStart): static
    {
        return $this->state(fn (): array => [
            'status' => AppointmentStatus::Confirmed,
            'starts_at' => Carbon::parse($localStart, 'Africa/Cairo')->utc(),
            'duration_minutes' => Appointment::DEFAULT_DURATION,
            'status_changed_at' => now(),
        ]);
    }

    public function withStatus(AppointmentStatus $status): static
    {
        return $this->state(['status' => $status, 'status_changed_at' => now()]);
    }

    /**
     * From a website that handles health information.
     */
    public function sensitive(): static
    {
        return $this->state(['sensitive' => true]);
    }
}
