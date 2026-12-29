<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The websites the owner keeps published when the plan drops (S16-06). Downgrades checks
 * they are published and no more than the new plan allows; none ticked keeps the most
 * recently published.
 */
class KeepPublishedWebsitesRequest extends FormRequest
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
            'websites' => ['sometimes', 'array', 'max:100'],
            'websites.*' => ['string', 'ulid'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'websites' => __('billing.validation.websites'),
            'websites.*' => __('billing.validation.websites'),
        ];
    }

    /**
     * @return list<string>
     */
    public function websiteIds(): array
    {
        return array_values(array_map(strval(...), (array) $this->input('websites', [])));
    }
}
