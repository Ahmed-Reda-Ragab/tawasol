<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Requests;

use App\Modules\Crm\Enums\ContactLifecycleStage;
use App\Support\Phone\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A contact's details (P3-03): name, email, phone (read into E.164, so it must be a
 * number the CRM can read), company and lifecycle stage. A contact keeps at least a
 * name, an email or a phone number.
 */
class UpdateContactRequest extends FormRequest
{
    /**
     * Authorization is the policy check in ContactController.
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
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50', static function (string $attribute, mixed $value, Closure $fail): void {
                if (PhoneNumber::toE164(is_string($value) ? $value : null, (string) config('crm.phone_region')) === null) {
                    $fail(__('crm.manual.phone_invalid'));
                }
            }],
            'company' => ['nullable', 'string', 'max:255'],
            'lifecycle_stage' => ['required', 'string', Rule::enum(ContactLifecycleStage::class)],
        ];
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->text('name') === null && $this->text('email') === null && $this->text('phone') === null) {
                    $validator->errors()->add('name', __('crm.contacts.edit.reachable'));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('crm.contacts.edit.name'),
            'email' => __('crm.contacts.edit.email'),
            'phone' => __('crm.contacts.edit.phone'),
            'company' => __('crm.contacts.edit.company'),
            'lifecycle_stage' => __('crm.contacts.edit.lifecycle_stage'),
        ];
    }

    /**
     * The contact's columns, with the email normalized and the phone in E.164.
     *
     * @return array{name: string|null, email: string|null, email_normalized: string|null, phone: string|null, phone_e164: string|null, company: string|null, lifecycle_stage: ContactLifecycleStage}
     */
    public function details(): array
    {
        $email = $this->text('email');
        $phone = $this->text('phone');

        return [
            'name' => $this->text('name'),
            'email' => $email,
            'email_normalized' => $email !== null ? mb_strtolower($email) : null,
            'phone' => $phone,
            'phone_e164' => PhoneNumber::toE164($phone, (string) config('crm.phone_region')),
            'company' => $this->text('company'),
            'lifecycle_stage' => ContactLifecycleStage::from($this->string('lifecycle_stage')->toString()),
        ];
    }

    private function text(string $key): ?string
    {
        $value = $this->input($key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
