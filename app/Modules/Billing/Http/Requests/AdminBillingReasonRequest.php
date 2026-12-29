<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The reason staff give for a billing action in the admin area (S16-08): starting a trial or
 * confirming a manual payment. It goes to the audit log. The admin area's middleware already
 * checked who is asking.
 */
class AdminBillingReasonRequest extends FormRequest
{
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
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    public function reason(): string
    {
        return trim($this->string('reason')->toString());
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'reason' => __('billing.validation.reason'),
        ];
    }
}
