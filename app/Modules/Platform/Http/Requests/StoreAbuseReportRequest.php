<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Requests;

use App\Modules\Platform\Enums\AbuseReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * A visitor's report about a website (P1-21). Anyone may send one; the route's rate
 * limit and the honeypot keep the queue clean. Details are required for "other".
 */
class StoreAbuseReportRequest extends FormRequest
{
    /**
     * A field people never see. Bots that fill it are thanked and ignored.
     */
    public const string HONEYPOT = 'company_website';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string|Enum>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::enum(AbuseReason::class)],
            'details' => ['nullable', 'string', 'max:2000', 'required_if:reason,'.AbuseReason::Other->value],
            'reporter_email' => ['nullable', 'string', 'email', 'max:255'],
        ];
    }

    public function isFromBot(): bool
    {
        return filled($this->input(self::HONEYPOT));
    }

    public function reason(): AbuseReason
    {
        return AbuseReason::from($this->string('reason')->toString());
    }

    public function details(): ?string
    {
        $details = trim($this->string('details')->toString());

        return $details === '' ? null : $details;
    }

    public function reporterEmail(): ?string
    {
        $email = trim($this->string('reporter_email')->toString());

        return $email === '' ? null : $email;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'reason' => __('abuse.form.reason'),
            'details' => __('abuse.form.details'),
            'reporter_email' => __('abuse.form.email'),
        ];
    }
}
