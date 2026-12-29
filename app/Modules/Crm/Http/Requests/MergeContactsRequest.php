<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The duplicate to merge into the contact being kept (P3-03).
 */
class MergeContactsRequest extends FormRequest
{
    /**
     * Authorization is the policy check in ContactMergeController, on both contacts.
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
            'duplicate' => ['required', 'string', 'max:26'],
        ];
    }

    public function duplicateId(): string
    {
        return $this->string('duplicate')->toString();
    }
}
