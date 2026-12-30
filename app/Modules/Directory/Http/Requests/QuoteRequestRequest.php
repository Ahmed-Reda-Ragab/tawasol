<?php

declare(strict_types=1);

namespace App\Modules\Directory\Http\Requests;

use App\Enums\Locale;
use App\Modules\Directory\DTOs\QuoteDetails;
use App\Modules\Directory\Services\DirectoryCatalog;
use App\Modules\Directory\Services\QuoteRequests;
use App\Support\Phone\PhoneNumber;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A visitor's quote request. The professionals must be listed and live when it is sent; the
 * controller checks that, since the list can change while the page is open.
 */
class QuoteRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', 'string', Rule::in(array_keys(app(QuoteRequests::class)->categories()))],
            'governorate' => ['nullable', 'string', Rule::in(app(DirectoryCatalog::class)->governorateKeys())],
            'professionals' => ['required', 'array', 'min:1', 'max:'.QuoteRequests::maxChoices()],
            'professionals.*' => ['string', 'distinct', 'ulid'],
            'details' => ['required', 'string', 'min:20', 'max:2000'],
            'budget' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:30', static function (string $attribute, mixed $value, Closure $fail): void {
                if (PhoneNumber::toE164(is_string($value) ? $value : null, (string) config('crm.phone_region')) === null) {
                    $fail('forms.errors.phone_invalid')->translate();
                }
            }],
            'email' => ['nullable', 'required_without:phone', 'string', 'email', 'max:255'],
            'consent' => ['accepted'],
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
            'professionals' => __('directory.quote.professionals'),
            'details' => __('directory.quote.details'),
            'budget' => __('forms.fields.budget'),
            'name' => __('forms.fields.name'),
            'phone' => __('forms.fields.phone'),
            'email' => __('forms.fields.email'),
            'consent' => __('forms.fields.consent'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'professionals.required' => __('directory.quote.choose_one'),
            'professionals.max' => __('directory.quote.choose_max', ['max' => QuoteRequests::maxChoices()]),
        ];
    }

    /**
     * @return list<string>
     */
    public function listingIds(): array
    {
        return array_values(array_map(strval(...), (array) $this->validated('professionals')));
    }

    public function details(): QuoteDetails
    {
        $text = fn (string $key): ?string => filled($this->validated($key)) ? trim((string) $this->validated($key)) : null;

        return new QuoteDetails(
            category: (string) $this->validated('category'),
            governorate: $text('governorate'),
            details: (string) $text('details'),
            budget: $text('budget'),
            name: (string) $text('name'),
            phone: $text('phone'),
            email: $text('email'),
            locale: Locale::current(),
        );
    }
}
