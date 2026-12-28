{{--
    SEO settings v0 (P1-24): per website language, the site title and description with
    live counters and a search result preview, and the sharing image picked from the
    website's library (or the profile photo); then the indexing switch. A normal form
    submit; Alpine only drives the counters and the preview.

    $website, $languages (list<Locale>), $seo (websites.seo), $fallbacks (what an empty
    title or description shows, from the profile), $host, $profilePhoto (url|null),
    $images (list of uuid, url, name), $titleMax, $descriptionMax.
--}}
@php
    $value = fn (string $key, string $code): string => (string) old("{$key}.{$code}", $seo[$key][$code] ?? '');
    $choice = 'flex cursor-pointer flex-col items-center gap-2 rounded-lg border border-stone-200 bg-white p-2 text-center text-xs text-stone-600 hover:border-stone-300 has-checked:border-brand-500 has-checked:ring-2 has-checked:ring-brand-500/20 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-brand-600';
@endphp

<x-layouts::app
    :title="__('seo.title')"
    :breadcrumbs="[['label' => __('websites.title'), 'url' => route('websites.index')], ['label' => $website->name, 'url' => route('websites.show', $website)], ['label' => __('seo.title')]]"
>
    <p class="max-w-3xl text-sm text-stone-600">{{ __('seo.intro') }}</p>

    <form method="POST" action="{{ route('websites.seo.update', $website) }}" class="flex flex-col gap-6">
        @csrf
        @method('PUT')

        <x-ui.card :title="__('seo.title')">
            <x-form.locale-tabs :locales="$languages">
                @foreach ($languages as $locale)
                    @php($code = $locale->value)
                    <x-form.locale-panel :locale="$locale">
                        <div
                            x-data="{ title: @js($value('title', $code)), description: @js($value('description', $code)) }"
                            class="grid gap-6 lg:grid-cols-2"
                        >
                            <div class="flex flex-col gap-5">
                                <div class="flex flex-col gap-1">
                                    <x-ui.input
                                        name="title[{{ $code }}]"
                                        :label="__('seo.fields.title')"
                                        :value="$value('title', $code)"
                                        :hint="__('seo.hints.title')"
                                        :maxlength="$titleMax"
                                        x-model="title"
                                    />
                                    <p class="text-end text-xs text-stone-500 tabular-nums" dir="ltr" aria-live="polite" x-text="title.length + ' / {{ $titleMax }}'">{{ __('seo.counter', ['count' => mb_strlen($value('title', $code)), 'max' => $titleMax]) }}</p>
                                </div>

                                <div class="flex flex-col gap-1">
                                    <x-ui.textarea
                                        name="description[{{ $code }}]"
                                        :label="__('seo.fields.description')"
                                        :value="$value('description', $code)"
                                        :hint="__('seo.hints.description')"
                                        rows="3"
                                        :maxlength="$descriptionMax"
                                        x-model="description"
                                    />
                                    <p class="text-end text-xs text-stone-500 tabular-nums" dir="ltr" aria-live="polite" x-text="description.length + ' / {{ $descriptionMax }}'">{{ __('seo.counter', ['count' => mb_strlen($value('description', $code)), 'max' => $descriptionMax]) }}</p>
                                </div>
                            </div>

                            <div class="flex flex-col gap-2">
                                <p class="text-sm font-medium text-stone-700">{{ __('seo.preview.title') }}</p>
                                <div class="flex flex-col gap-1 rounded-lg border border-stone-200 bg-white p-4 shadow-xs" lang="{{ $code }}" dir="{{ $locale->direction() }}">
                                    <p class="truncate text-sm text-stone-600" dir="ltr">{{ $host }}</p>
                                    <p class="truncate text-lg text-sky-800" x-text="title || @js($fallbacks['title'][$code] ?? $website->name)">{{ $value('title', $code) ?: ($fallbacks['title'][$code] ?? $website->name) }}</p>
                                    <p class="line-clamp-2 text-sm text-stone-600" x-text="description || @js($fallbacks['description'][$code] ?? '')">{{ $value('description', $code) ?: ($fallbacks['description'][$code] ?? '') }}</p>
                                </div>
                                <p class="text-xs text-stone-500">{{ __('seo.preview.note') }}</p>
                            </div>
                        </div>

                        <fieldset class="flex flex-col gap-3">
                            <legend class="text-sm font-medium text-stone-700">{{ __('seo.fields.image') }}</legend>
                            <p class="text-sm text-stone-500">{{ __('seo.hints.image') }}</p>

                            <div class="grid grid-cols-3 gap-3 sm:grid-cols-5 lg:grid-cols-7">
                                <label class="{{ $choice }}">
                                    <input type="radio" name="image[{{ $code }}]" value="" class="sr-only" @checked($value('image', $code) === '')>
                                    @if ($profilePhoto)
                                        <img src="{{ $profilePhoto }}" alt="" class="aspect-square w-full rounded-md object-cover">
                                    @else
                                        <span class="flex aspect-square w-full items-center justify-center rounded-md bg-stone-100 text-stone-400" aria-hidden="true">
                                            <x-ui.icon name="user" class="size-6" />
                                        </span>
                                    @endif
                                    {{ $profilePhoto ? __('seo.profile_photo') : __('seo.no_photo') }}
                                </label>

                                @foreach ($images as $image)
                                    <label class="{{ $choice }}">
                                        <input type="radio" name="image[{{ $code }}]" value="{{ $image['uuid'] }}" class="sr-only" @checked($value('image', $code) === $image['uuid'])>
                                        <img src="{{ $image['url'] }}" alt="" class="aspect-square w-full rounded-md object-cover">
                                        <span class="w-full truncate" dir="auto">{{ $image['name'] }}</span>
                                    </label>
                                @endforeach
                            </div>

                            @if ($images === [])
                                <p class="text-sm text-stone-500">{{ __('seo.hints.no_images') }}</p>
                            @endif
                            <x-ui.error :for="'image['.$code.']'" />
                        </fieldset>
                    </x-form.locale-panel>
                @endforeach
            </x-form.locale-tabs>
        </x-ui.card>

        <x-ui.card>
            <input type="hidden" name="index" value="0">
            <x-ui.checkbox name="index" :label="__('seo.fields.index')" :hint="__('seo.hints.index')" :checked="(bool) ($seo['index'] ?? true)" />

            <x-slot:footer>
                <x-ui.button type="submit">{{ __('seo.save') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.card>
    </form>
</x-layouts::app>
