<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Requests;

use App\Modules\Sites\Models\Website;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * One image for a website's library (P1-26). The type is sniffed from the content,
 * never taken from the name, so a renamed text file or an SVG is refused. The pixel
 * limits are read from the image header before any conversion decodes it.
 */
class StoreWebsiteImageRequest extends FormRequest
{
    /**
     * The longest side in pixels. A square at this limit is 36 megapixels, which
     * GD decodes in about 150 MB of memory, so no separate pixel count is needed.
     */
    public const int MAX_SIDE = 6000;

    /**
     * Authorization is the policy check in WebsiteMediaController.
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
            'file' => [
                'bail',
                'required',
                'file',
                'image',
                'mimetypes:'.implode(',', Website::IMAGE_TYPES),
                'max:'.intdiv($this->maxBytes(), 1024),
                $this->withinPixelLimits(...),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.image' => __('media.validation.type'),
            'file.mimetypes' => __('media.validation.type'),
            'file.max' => __('media.validation.too_big', ['max' => intdiv($this->maxBytes(), 1024 * 1024)]),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'file' => __('media.fields.file'),
        ];
    }

    /**
     * getimagesize() reads only the header, so a huge image is refused before it is decoded.
     */
    private function withinPixelLimits(string $attribute, mixed $value, Closure $fail): void
    {
        $size = $value instanceof UploadedFile ? @getimagesize((string) $value->getRealPath()) : false;

        if ($size === false) {
            $fail(__('media.validation.type'));

            return;
        }

        [$width, $height] = $size;

        if ($width > self::MAX_SIDE || $height > self::MAX_SIDE) {
            $fail(__('media.validation.too_many_pixels', ['width' => self::MAX_SIDE, 'height' => self::MAX_SIDE]));
        }
    }

    private function maxBytes(): int
    {
        return (int) config('media-library.max_file_size');
    }
}
