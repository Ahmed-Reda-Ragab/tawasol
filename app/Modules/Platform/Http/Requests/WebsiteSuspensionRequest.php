<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The reason staff give to suspend a website or to lift its suspension (P1-20), and,
 * when suspending, the message its owner reads (Q6).
 * The admin area's middleware already checked who is asking.
 */
class WebsiteSuspensionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:255'],
            ...($this->isMethod('POST') ? ['owner_message' => ['required', 'string', 'min:10', 'max:500']] : []),
        ];
    }

    public function reason(): string
    {
        return trim($this->string('reason')->toString());
    }

    public function ownerMessage(): string
    {
        return trim($this->string('owner_message')->toString());
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'reason' => __('admin.websites.reason'),
            'owner_message' => __('admin.websites.owner_message'),
        ];
    }
}
