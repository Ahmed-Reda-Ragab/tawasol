{{--
    The live preview: the draft in an iframe (websites.preview, embed=1) in one of the
    website's languages, drawn at phone (375 px), tablet (768 px) or desktop width (1280 px,
    or the whole panel when it is wider) and scaled down to fit the panel. The width is
    remembered in the browser for the signed-in user. sectionEditor swaps the selected
    section in while the owner types (live preview), reloads the frame after every save
    and scrolls it to the selected section.
--}}
@php
    $toggleButton = 'inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium text-stone-600 hover:text-stone-900 focus-visible:outline-2 focus-visible:outline-brand-600 aria-pressed:bg-stone-900 aria-pressed:text-white';
@endphp

<div class="flex flex-col gap-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-base font-semibold text-stone-900">{{ __('editor.preview.title') }}</h2>

        <div class="flex flex-wrap items-center gap-2">
            @if (count($languages) > 1)
                <div role="group" aria-label="{{ __('editor.preview.language') }}" class="inline-flex rounded-lg border border-stone-300 bg-white p-0.5">
                    @foreach ($languages as $locale)
                        <button
                            type="button"
                            lang="{{ $locale->value }}"
                            class="{{ $toggleButton }}"
                            aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                            x-bind:aria-pressed="(previewLanguage === @js($locale->value)).toString()"
                            x-on:click="setPreviewLanguage(@js($locale->value))"
                        >{{ $locale->nativeName() }}</button>
                    @endforeach
                </div>
            @endif

            <div role="group" aria-label="{{ __('editor.preview.device') }}" class="inline-flex rounded-lg border border-stone-300 bg-white p-0.5" data-preview-devices>
                @foreach (['mobile' => 'phone', 'tablet' => 'device-tablet', 'desktop' => 'computer-desktop'] as $device => $icon)
                    <button
                        type="button"
                        class="{{ $toggleButton }}"
                        data-device="{{ $device }}"
                        title="{{ __('editor.preview.'.$device.'_hint') }}"
                        aria-pressed="{{ $device === 'mobile' ? 'true' : 'false' }}"
                        x-bind:aria-pressed="(device === @js($device)).toString()"
                        x-on:click="setDevice(@js($device))"
                    >
                        <x-ui.icon :name="$icon" class="size-4" />
                        <span class="max-sm:sr-only">{{ __('editor.preview.'.$device) }}</span>
                    </button>
                @endforeach
            </div>

            <button
                type="button"
                x-on:click="reloadPreview()"
                title="{{ __('editor.preview.reload') }}"
                class="inline-flex size-8 items-center justify-center rounded-md text-stone-600 hover:bg-stone-100 hover:text-stone-900 focus-visible:outline-2 focus-visible:outline-brand-600"
            >
                <x-ui.icon name="arrow-path" class="size-4" />
                <span class="sr-only">{{ __('editor.preview.reload') }}</span>
            </button>
        </div>
    </div>

    <div data-editor-preview-box class="flex h-[70dvh] items-start justify-center overflow-hidden rounded-xl border border-stone-200 bg-stone-100 lg:h-[calc(100dvh-10rem)]">
        <iframe
            data-editor-preview
            src="{{ $previewUrls[$contentLocale->value] }}"
            title="{{ __('editor.preview.frame', ['website' => $website->name]) }}"
            x-on:load="onPreviewLoad()"
            class="shrink-0 origin-top border-0 bg-white"
            style="width: 100%; height: 100%;"
            x-bind:style="frameStyle()"
        ></iframe>
    </div>
</div>
