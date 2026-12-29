<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Requests;

use App\Modules\Sites\DTOs\AppointmentSettings;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A website's appointment requests (P3-16): enabled, and sensitive for a website that
 * handles health information. An unticked box is not sent, so both default to off.
 */
class UpdateWebsiteAppointmentsRequest extends FormRequest
{
    /**
     * Authorization is the policy check in WebsiteAppointmentsController.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['sometimes', 'boolean'],
            'sensitive' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'enabled' => __('websites.appointments.enabled'),
            'sensitive' => __('websites.appointments.sensitive'),
        ];
    }

    public function settings(): AppointmentSettings
    {
        return new AppointmentSettings($this->boolean('enabled'), $this->boolean('sensitive'));
    }
}
