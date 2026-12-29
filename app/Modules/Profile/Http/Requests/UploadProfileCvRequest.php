<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A CV upload for one language (P2-18): a PDF, told by its content (not its name or the
 * browser's type), within config media.cv_max_kilobytes. Errors go to the language's own
 * bag (cv_ar, cv_en) because the profile page has one CV form per language.
 */
class UploadProfileCvRequest extends FormRequest
{
    public const string FIELD = 'cv';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * The error bag of the CV form for the language.
     */
    public static function errorBagFor(string $locale): string
    {
        return self::FIELD.'_'.$locale;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            self::FIELD => ['required', 'file', 'mimetypes:application/pdf', 'extensions:pdf', 'max:'.self::maxKilobytes()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            self::FIELD.'.mimetypes' => __('profile.cv.not_pdf'),
            self::FIELD.'.extensions' => __('profile.cv.not_pdf'),
            self::FIELD.'.max' => __('profile.cv.too_big', ['max' => (int) round(self::maxKilobytes() / 1024)]),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [self::FIELD => __('profile.cv.file')];
    }

    public static function maxKilobytes(): int
    {
        return max(1, (int) config('media.cv_max_kilobytes', 5120));
    }

    protected function prepareForValidation(): void
    {
        $this->errorBag = self::errorBagFor((string) $this->route('locale'));
    }
}
