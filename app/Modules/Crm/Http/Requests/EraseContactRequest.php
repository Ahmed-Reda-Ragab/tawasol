<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Erasing a contact (P3-13) cannot be undone, so it takes the member's password.
 * Errors go to their own bag, shown on the erase form only.
 */
class EraseContactRequest extends FormRequest
{
    /** @var string */
    protected $errorBag = 'contactErasure';

    /**
     * Authorization is the policy check in ContactErasureController.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'current_password:web'],
        ];
    }
}
