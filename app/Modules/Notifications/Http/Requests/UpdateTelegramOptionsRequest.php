<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A Telegram channel's options (P1-17): hide_contact_details, a checkbox
 * (absent means off).
 */
class UpdateTelegramOptionsRequest extends FormRequest
{
    /**
     * Authorization is the policy check in TelegramChannelController.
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
            'hide_contact_details' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'hide_contact_details' => __('notifications.settings.telegram.hide_contact_details'),
        ];
    }

    public function hidesContactDetails(): bool
    {
        return $this->boolean('hide_contact_details');
    }
}
