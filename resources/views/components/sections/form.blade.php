{{--
    The settings form of one section, generated from its type's fields (plan §5.7, P1-30).

    <x-sections.form :type="$registry->find($section->type)" :content="$section->content" :locales="$website->languages()" />
    <x-sections.form … :website="$website" :images="$images" />   with image upload and the library (the editor)

    - Fields post as content[{locale}][{field}].
    - Shared fields (Field::translatable() is false) render once, above the language tabs, and
      post under the first language only; SectionForm copies them into the others.
    - Translated fields sit in one language tab each. Lists with translated parts (repeaters,
      galleries) render once, below the tab panels: each item shows its shared parts, and its
      translated parts in the language of the open tab.
    - With one language there are no tabs and the fields keep the type's order.
    - Each tab counts its missing translations live (sectionFields, resources/js/editor/fields/form.js).

    $website: enables the image widgets (upload, library). Without it an image keeps its value
    in a hidden input and the widget says that uploads arrive with the editor.
    $images:  uuid => library JSON (WebsiteImageResource) of the images the content shows, so the
    widgets draw their thumbnails without a request.
--}}
@props([
    'type',
    'content' => [],
    'locales',
    'website' => null,
    'images' => [],
])

@php
    $locales = array_map(
        static fn (\App\Enums\Locale|string $locale): \App\Enums\Locale => $locale instanceof \App\Enums\Locale ? $locale : \App\Enums\Locale::from($locale),
        $locales,
    );
    $content = is_array($content) ? $content : [];
    $first = $locales[0];
    $multilingual = count($locales) > 1;
    $prefix = \App\Modules\Sites\Services\SectionForm::PREFIX;

    $shared = [];
    $translated = [];
    $lists = [];

    foreach ($type->fields() as $field) {
        if (! $multilingual) {
            $translated[] = $field;
        } elseif (! $field->translatable()) {
            $shared[] = $field;
        } elseif ($field instanceof \App\Modules\Sites\DTOs\Fields\RepeaterField) {
            $lists[] = $field;
        } else {
            $translated[] = $field;
        }
    }

    $maxBytes = (int) config('media-library.max_file_size');
    $media = $website === null ? null : [
        'index' => route('websites.media.index', $website),
        'store' => route('websites.media.store', $website),
        'destroy' => route('websites.media.destroy', [$website, '00000000-0000-0000-0000-000000000000']),
        'token' => csrf_token(),
        'types' => \App\Modules\Sites\Models\Website::IMAGE_TYPES,
        'maxBytes' => $maxBytes,
        'maxMegabytes' => intdiv($maxBytes, 1024 * 1024),
        'messages' => [
            'wrongType' => __('media.validation.type'),
            'tooBig' => __('media.validation.too_big', ['max' => intdiv($maxBytes, 1024 * 1024)]),
            'throttled' => __('editor.image.throttled'),
            'failed' => __('editor.image.failed'),
            'uploading' => __('editor.image.uploading'),
            'uploaded' => __('editor.image.uploaded'),
            'chosen' => __('editor.image.chosen'),
            'removed' => __('editor.image.removed'),
        ],
    ];
    $missing = $multilingual ? app(\App\Modules\Sites\Services\SectionForm::class)->missingTranslations($type, $content, $locales) : [];
@endphp

<div x-data="sectionFields" x-on:input="recount()" x-on:change="recount()" data-section-fields {{ $attributes->class('flex flex-col gap-6') }}>
    @if ($shared !== [])
        <fieldset data-shared-fields class="flex flex-col gap-4 rounded-lg border border-stone-200 bg-stone-50/60 p-4">
            <legend class="px-1 text-sm font-semibold text-stone-900">{{ __('editor.content.shared') }}</legend>
            <p class="-mt-2 text-sm text-stone-500">{{ __('editor.content.shared_hint') }}</p>

            @foreach ($shared as $field)
                <x-sections.field
                    :field="$field"
                    :name="$prefix.'['.$first->value.']['.$field->key.']'"
                    :value="$content[$first->value][$field->key] ?? null"
                    :content="$content"
                    :locales="$locales"
                    :images="$images"
                    :media="$media"
                />
            @endforeach
        </fieldset>
    @endif

    @if ($translated !== [] || $lists !== [])
        <x-form.locale-tabs :locales="$locales" :badges="$multilingual" :missing="$missing" data-locale-tabs>
            @foreach ($locales as $locale)
                <x-form.locale-panel :locale="$locale" x-on:editor-reveal="tabbed && select({{ \Illuminate\Support\Js::from($locale->value) }})">
                    @foreach ($translated as $field)
                        <x-sections.field
                            :field="$field"
                            :name="$prefix.'['.$locale->value.']['.$field->key.']'"
                            :value="$content[$locale->value][$field->key] ?? null"
                            :content="$content"
                            :locales="$locales"
                            :images="$images"
                            :media="$media"
                        />
                    @endforeach
                </x-form.locale-panel>
            @endforeach

            @foreach ($lists as $field)
                <x-sections.field
                    :field="$field"
                    :name="$prefix.'['.$first->value.']['.$field->key.']'"
                    :content="$content"
                    :locales="$locales"
                    :images="$images"
                    :media="$media"
                />
            @endforeach
        </x-form.locale-tabs>
    @endif

    @if ($media !== null)
        <x-sections.image-library :media="$media" />
    @endif
</div>
