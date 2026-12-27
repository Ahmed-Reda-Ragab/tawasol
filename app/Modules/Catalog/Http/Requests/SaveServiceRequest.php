<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Enums\PriceType;
use App\Modules\Catalog\Models\Service;
use App\Support\Localization\Translations;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create or edit a service. The name is required in the workspace's default
 * language; an amount is required for the price types that show one, and
 * ignored for the others (the field is hidden for them).
 */
class SaveServiceRequest extends FormRequest
{
    /**
     * Authorization is the policy check in ServiceController.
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
        $mainLanguage = app(CurrentWorkspace::class)->require()->defaultLocale;
        $type = PriceType::tryFrom((string) $this->input('price_type'));

        return [
            ...Translations::rules('name', required: [$mainLanguage], rules: ['string', 'max:120']),
            ...Translations::rules('summary', required: [], rules: ['string', 'max:300']),
            ...Translations::rules('description', required: [], rules: ['string', 'max:5000']),
            'price_type' => ['required', Rule::enum(PriceType::class)],
            'price_amount' => [Rule::excludeIf(! ($type?->hasAmount() ?? false)), 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'currency' => ['required', Rule::in(Service::CURRENCIES)],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...Translations::attributes('name', __('services.fields.name')),
            ...Translations::attributes('summary', __('services.fields.summary')),
            ...Translations::attributes('description', __('services.fields.description')),
            'price_type' => __('services.fields.price_type'),
            'price_amount' => __('services.fields.price_amount'),
            'currency' => __('services.fields.currency'),
            'is_active' => __('services.fields.is_active'),
        ];
    }
}
