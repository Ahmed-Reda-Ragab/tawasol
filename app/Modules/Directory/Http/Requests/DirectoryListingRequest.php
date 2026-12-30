<?php

declare(strict_types=1);

namespace App\Modules\Directory\Http\Requests;

use App\Modules\Directory\DTOs\DirectoryChoice;
use App\Modules\Directory\Services\DirectoryCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * An owner's place in the directory. Someone who does not work online has to say where they are.
 */
class DirectoryListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(DirectoryCatalog $catalog): array
    {
        return [
            'category' => ['required', 'string', Rule::in($catalog->categoryKeys())],
            'governorate' => ['nullable', 'required_without:works_online', 'string', Rule::in($catalog->governorateKeys())],
            'works_online' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category' => __('directory.fields.category'),
            'governorate' => __('directory.fields.governorate'),
            'works_online' => __('directory.fields.works_online'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['governorate.required_without' => __('directory.listing.place_needed')];
    }

    public function choice(): DirectoryChoice
    {
        $governorate = $this->string('governorate')->toString();

        return new DirectoryChoice($this->string('category')->toString(), $governorate === '' ? null : $governorate, $this->boolean('works_online'));
    }
}
