<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Requests;

use App\Modules\Crm\Actions\ConfirmAppointment;
use App\Modules\Crm\Enums\AppointmentStatus;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Services\ContactLinks;
use App\Support\Localization\LocalizedFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A date and time the owner sets for an appointment (P3-16), read in the appointment's
 * time zone, and how the visitor is told: by email (needs the visitor's address), by
 * WhatsApp (needs a number WhatsApp can read) or not at all. The time must be ahead, and
 * the appointment still open for this change (statuses()).
 */
abstract class AppointmentTimeRequest extends FormRequest
{
    /**
     * The statuses the appointment may have for this change.
     *
     * @return list<AppointmentStatus>
     */
    abstract protected function statuses(): array;

    /**
     * Authorization is the policy check in the controller.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'notify' => ['required', 'string', Rule::in([ConfirmAppointment::NOTIFY_EMAIL, ConfirmAppointment::NOTIFY_WHATSAPP, ConfirmAppointment::NOTIFY_NONE])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'date' => __('appointments.fields.date'),
            'time' => __('appointments.fields.time'),
            'duration' => __('appointments.fields.duration'),
            'notify' => __('appointments.fields.notify'),
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $appointment = $this->appointment();

                if (! in_array($appointment->status, $this->statuses(), true)) {
                    $validator->errors()->add('date', __('appointments.validation.closed'));

                    return;
                }

                if (! $this->start()->isFuture()) {
                    $validator->errors()->add('time', __('appointments.validation.past'));
                }

                $notify = $this->notify();

                if ($notify === ConfirmAppointment::NOTIFY_EMAIL && ContactLinks::email($appointment->contact->email) === null) {
                    $validator->errors()->add('notify', __('appointments.validation.no_email'));
                }

                if ($notify === ConfirmAppointment::NOTIFY_WHATSAPP && ContactLinks::whatsappText($appointment->contact->phone_e164, '') === null) {
                    $validator->errors()->add('notify', __('appointments.validation.no_whatsapp'));
                }
            },
        ];
    }

    /**
     * The chosen moment, in the appointment's time zone.
     */
    public function start(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat(
            'Y-m-d H:i',
            $this->string('date')->toString().' '.$this->string('time')->toString(),
            $this->appointment()->timezone ?? LocalizedFormatter::DEFAULT_TIMEZONE,
        ) ?: CarbonImmutable::now();
    }

    public function notify(): string
    {
        return $this->string('notify')->toString();
    }

    protected function appointment(): Appointment
    {
        $appointment = $this->route('appointment');
        abort_unless($appointment instanceof Appointment, 404);

        return $appointment;
    }
}
