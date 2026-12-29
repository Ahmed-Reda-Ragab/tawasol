<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Requests;

use App\Modules\Crm\Enums\SpamBlockType;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Services\SpamFolder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Blocks an email or an IP (P3-08): type, plus either the submission to take it from
 * (submission, an id of the current workspace) or, for an email, the address itself.
 */
class StoreSpamBlockRequest extends FormRequest
{
    private ?FormSubmission $submission = null;

    /**
     * Authorization is the policy check in SpamBlockController.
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
            'type' => ['required', 'string', Rule::enum(SpamBlockType::class)],
            'submission' => ['nullable', 'string', 'max:26'],
            'email' => ['exclude_unless:type,'.SpamBlockType::Email->value, 'nullable', 'required_without:submission', 'string', 'email:rfc', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => __('crm.spam.block_type'),
            'email' => __('crm.spam.block_email_field'),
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

                if ($this->filled('submission')) {
                    $this->submission = FormSubmission::query()->find($this->string('submission')->toString());

                    if ($this->blockedValue() === null) {
                        $validator->errors()->add('submission', __('crm.spam.nothing_to_block'));
                    }
                } elseif ($this->type() === SpamBlockType::Ip) {
                    $validator->errors()->add('submission', __('crm.spam.nothing_to_block'));
                }
            },
        ];
    }

    public function type(): SpamBlockType
    {
        return SpamBlockType::from($this->string('type')->toString());
    }

    /**
     * The email or IP hash to block: from the submission when one is given, else the email typed.
     */
    public function blockedValue(): ?string
    {
        if ($this->filled('submission')) {
            return match ($this->type()) {
                SpamBlockType::Email => $this->submission !== null ? SpamFolder::answer($this->submission, 'email') : null,
                SpamBlockType::Ip => $this->submission?->ip_hash,
            };
        }

        $email = $this->validated('email');

        return is_string($email) ? $email : null;
    }
}
