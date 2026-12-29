<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Requests;

use App\Enums\Locale;
use App\Modules\Profile\Enums\ProfileCollection;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * What every profile list form shares: the item's name is required in the workspace's
 * main language, years fall in a sensible range, and a full list takes no new item.
 */
abstract class SaveProfileItemRequest extends FormRequest
{
    public const int MIN_YEAR = 1950;

    /** How far ahead a year may be (a contract's planned end, a certificate's expiry). */
    public const int YEARS_AHEAD = 10;

    abstract protected function collection(): ProfileCollection;

    /**
     * Authorization is the policy check in the controller.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $collection = $this->collection();

                if ($this->isMethod('POST') && $collection->model()::query()->count() >= ProfileCollection::MAX_ITEMS) {
                    $validator->errors()->add(
                        $collection->titleAttribute().'.'.$this->mainLanguage()->value,
                        __('profile.validation.list_full', ['max' => ProfileCollection::MAX_ITEMS]),
                    );
                }
            },
            ...$this->moreChecks(),
        ];
    }

    /**
     * Checks across fields, after the rules pass for them.
     *
     * @return list<callable(Validator): void>
     */
    protected function moreChecks(): array
    {
        return [];
    }

    protected function mainLanguage(): Locale
    {
        return app(CurrentWorkspace::class)->require()->defaultLocale;
    }

    /**
     * @return list<string>
     */
    protected function yearRules(bool $required = false): array
    {
        return [$required ? 'required' : 'nullable', 'integer', 'between:'.self::MIN_YEAR.','.(now()->year + self::YEARS_AHEAD)];
    }

    /**
     * @return list<string>
     */
    protected function monthRules(bool $required = false): array
    {
        return [$required ? 'required' : 'nullable', 'integer', 'between:1,12'];
    }

    /**
     * A month as one number to compare (year × 12 + month), or null when either part is
     * missing or not a number.
     */
    protected function monthIndex(string $yearKey, string $monthKey): ?int
    {
        $year = $this->input($yearKey);
        $month = $this->input($monthKey);

        return is_numeric($year) && is_numeric($month) ? (int) $year * 12 + (int) $month : null;
    }
}
