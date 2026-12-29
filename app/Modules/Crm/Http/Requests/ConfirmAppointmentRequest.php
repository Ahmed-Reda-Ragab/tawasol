<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Requests;

use App\Modules\Crm\Enums\AppointmentStatus;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Confirming an appointment (P3-16): a date, a time and a length (15 minutes to 4 hours),
 * and how the visitor is told. A requested or confirmed appointment can take a new time.
 */
class ConfirmAppointmentRequest extends AppointmentTimeRequest
{
    /** @var list<int> */
    public const array DURATIONS = [15, 30, 45, 60, 90, 120, 180, 240];

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'duration' => ['required', 'integer', 'in:'.implode(',', self::DURATIONS)],
        ];
    }

    public function duration(): int
    {
        return $this->integer('duration');
    }

    protected function statuses(): array
    {
        return [AppointmentStatus::Requested, AppointmentStatus::Confirmed];
    }
}
