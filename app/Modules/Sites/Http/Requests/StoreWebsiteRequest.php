<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Requests;

use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Services\PresetRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWebsiteRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:120'],
            'languages' => ['required', Rule::enum(SiteLanguages::class)],
            'preset' => ['required', 'string', Rule::in(array_keys(app(PresetRegistry::class)->all()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('websites.fields.name'),
            'languages' => __('websites.fields.languages'),
            'preset' => __('websites.fields.preset'),
        ];
    }
}
