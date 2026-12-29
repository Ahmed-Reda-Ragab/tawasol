<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Requests;

use App\Modules\Crm\Enums\AppointmentStatus;
use App\Modules\Crm\Models\Appointment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Declining a request, or marking a confirmed appointment completed, no-show or cancelled
 * (P3-16): only a move AppointmentStatus::next() allows from the current status.
 */
class UpdateAppointmentStatusRequest extends FormRequest
{
    /**
     * Authorization is the policy check in AppointmentStatusController.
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
            'status' => ['required', 'string', Rule::in(array_map(static fn (AppointmentStatus $status): string => $status->value, AppointmentStatus::settable()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => __('appointments.fields.status'),
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $appointment = $this->route('appointment');

                if ($validator->errors()->isEmpty() && $appointment instanceof Appointment && ! in_array($this->status(), $appointment->status->next(), true)) {
                    $validator->errors()->add('status', __('appointments.validation.status', ['status' => $appointment->status->label()]));
                }
            },
        ];
    }

    public function status(): AppointmentStatus
    {
        return AppointmentStatus::from($this->string('status')->toString());
    }
}
