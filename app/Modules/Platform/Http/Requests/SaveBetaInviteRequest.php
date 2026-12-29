<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Requests;

use App\Modules\Platform\Models\BetaInvite;
use App\Modules\Platform\Services\InviteCodes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * An invite code staff create or change in /admin/invites (P2-16). The code is optional
 * (one is made up) and only set on creation; the number of uses cannot drop below the uses
 * already taken; the last day may not be in the past. The admin area's middleware already
 * checked who is asking.
 */
class SaveBetaInviteRequest extends FormRequest
{
    public const int MAX_USES = 10000;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $invite = $this->route('invite');
        $used = $invite instanceof BetaInvite ? $invite->used_count : 0;

        return [
            ...$invite instanceof BetaInvite ? [] : [
                'code' => ['nullable', 'string', 'regex:'.InviteCodes::PATTERN, Rule::unique(BetaInvite::class, 'code')],
            ],
            'max_uses' => ['required', 'integer', 'min:'.max(1, $used), 'max:'.self::MAX_USES],
            'expires_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => __('beta.invites.code'),
            'max_uses' => __('beta.invites.max_uses'),
            'expires_on' => __('beta.invites.expires_on'),
            'note' => __('beta.invites.note'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => __('beta.invites.code_format'),
            'max_uses.min' => __('beta.invites.below_used', ['count' => $this->route('invite') instanceof BetaInvite ? $this->route('invite')->used_count : 1]),
        ];
    }

    /**
     * Codes are compared upper case without spaces.
     */
    protected function prepareForValidation(): void
    {
        $code = $this->input('code');

        if (is_string($code)) {
            $this->merge(['code' => app(InviteCodes::class)->normalize($code)]);
        }
    }
}
