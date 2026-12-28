<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Requests;

use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Rules\WebsiteSlug;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * The website's name, and its address (slug) when the form sends one (P1-09).
 */
class UpdateWebsiteRequest extends FormRequest
{
    /**
     * Authorization is the policy check in WebsiteController.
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
        $website = $this->route('website');

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['sometimes', 'required', 'string', new WebsiteSlug($website instanceof Website ? $website : null)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('websites.fields.name'),
            'slug' => __('publishing.fields.slug'),
        ];
    }

    /**
     * Addresses are lowercase; spaces around them are dropped.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('slug'))) {
            $this->merge(['slug' => Str::lower(trim($this->input('slug')))]);
        }
    }
}
