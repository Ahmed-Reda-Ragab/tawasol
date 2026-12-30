<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The beta waitlist form (P2-16), shown on the sign-up page in waitlist mode. Anyone may
 * send it; the route is rate limited and the form has a honeypot.
 */
class JoinWaitlistRequest extends FormRequest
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
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'profession' => ['required', 'string', 'max:120'],
            'colleague' => ['nullable', 'string', 'alpha_num:ascii', 'max:12'],
        ];
    }

    public function isFromBot(): bool
    {
        return filled($this->input(self::HONEYPOT));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('validation.attributes.name'),
            'email' => __('validation.attributes.email'),
            'profession' => __('beta.waitlist.profession'),
        ];
    }
}
