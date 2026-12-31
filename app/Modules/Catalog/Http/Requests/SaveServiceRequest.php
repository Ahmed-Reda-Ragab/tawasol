<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Enums\PriceType;
use App\Modules\Catalog\Models\Service;
use App\Support\Localization\Translations;
use App\Support\Tenancy\CurrentWorkspace;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

/**
 * Create or edit a service. The name is required in the workspace's default
 * language; an amount is required for the price types that show one, and
 * ignored for the others (the field is hidden for them). What is included is one item per
 * line (S25). An add-on needs a name in the default language and a price; a row left
 * empty is dropped.
 */
class SaveServiceRequest extends FormRequest
{
    /** The longest side of an image in pixels, as in a website's library. */
    public const int MAX_SIDE = 6000;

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
            ...Translations::rules('features', required: [], rules: ['string', 'max:2500', static function (string $attribute, mixed $value, Closure $fail): void {
                $lines = Service::lines(is_string($value) ? $value : null);

                if (count($lines) > Service::MAX_FEATURES) {
                    $fail(__('services.validation.too_many_features', ['max' => Service::MAX_FEATURES]));
                } elseif (max([0, ...array_map(mb_strlen(...), $lines)]) > Service::FEATURE_MAX_LENGTH) {
                    $fail(__('services.validation.feature_too_long', ['max' => Service::FEATURE_MAX_LENGTH]));
                }
            }]),
            'delivery_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'addons' => ['nullable', 'array', 'max:'.Service::MAX_ADDONS],
            ...Translations::rules('addons.*.name', required: [$mainLanguage], rules: ['string', 'max:120']),
            'addons.*.id' => ['nullable', 'string'],
            'addons.*.price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'image' => ['nullable', File::image()
                ->types(['jpg', 'jpeg', 'png', 'webp'])
                ->max(intdiv((int) config('media-library.max_file_size'), 1024))
                ->dimensions(Rule::dimensions()->maxWidth(self::MAX_SIDE)->maxHeight(self::MAX_SIDE))],
            'remove_image' => ['boolean'],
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
            ...Translations::attributes('features', __('services.fields.features')),
            ...Translations::attributes('addons.*.name', __('services.fields.addon_name')),
            'delivery_days' => __('services.fields.delivery_days'),
            'addons' => __('services.addons.title'),
            'addons.*.price' => __('services.fields.addon_price'),
            'image' => __('services.fields.image'),
            'price_type' => __('services.fields.price_type'),
            'price_amount' => __('services.fields.price_amount'),
            'currency' => __('services.fields.currency'),
            'is_active' => __('services.fields.is_active'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $rows = $this->input('addons');

        if (is_array($rows)) {
            $this->merge(['addons' => array_values(array_filter($rows, static fn (mixed $row): bool => ! is_array($row)
                || filled($row['price'] ?? null)
                || array_filter((array) ($row['name'] ?? []), filled(...)) !== []))]);
        }
    }
}
