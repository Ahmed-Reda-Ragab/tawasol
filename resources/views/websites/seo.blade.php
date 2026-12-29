{{--
    SEO settings (P1-24, P2-09): per website language, the site title and description with
    live counters, a search result preview and a shared link preview, and the sharing image
    picked from the website's library (or the profile photo); then, for the whole site, the
    icon (favicon) from the library, the Search Console verification code and the indexing
    switch. A normal form submit; Alpine only drives the counters and the previews.

    The counters count against $titleMax and $descriptionMax (what search results show in
    full) and warn beyond them; the fields accept up to $titleLimit and $descriptionLimit.

    $website, $languages (list<Locale>), $seo (websites.seo), $fallbacks (what an empty
    title or description shows, from the profile), $host, $profilePhoto (url|null),
    $images (list of uuid, url, name), $titleMax, $descriptionMax, $titleLimit, $descriptionLimit.
--}}
@php
    $value = fn (string $key, string $code): string => (string) old("{$key}.{$code}", $seo[$key][$code] ?? '');
    $imageUrls = collect($images)->pluck('url', 'uuid')->all();
    $favicon = (string) old('favicon', $seo['favicon'] ?? '');
    $choice = 'flex cursor-pointer flex-col items-center gap-2 rounded-lg border border-stone-200 bg-white p-2 text-center text-xs text-stone-600 hover:border-stone-300 has-checked:border-brand-500 has-checked:ring-2 has-checked:ring-brand-500/20 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-brand-600';
@endphp

<x-layouts::app
    help="publish-share"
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
                    @php
                        $code = $locale->value;
                        $title = $value('title', $code);
                        $description = $value('description', $code);
                        $imageUrl = $value('image', $code) !== '' ? ($imageUrls[$value('image', $code)] ?? null) : $profilePhoto;
                        $fallbackTitle = $fallbacks['title'][$code] ?? $website->name;
                        $fallbackDescription = $fallbacks['description'][$code] ?? '';
                    @endphp
                    <x-form.locale-panel :locale="$locale">
                        <div
                            x-data="{ title: @js($title), description: @js($description), image: @js($imageUrl) }"
                            class="flex flex-col gap-6"
                        >
                            <div class="grid gap-6 lg:grid-cols-2">
                                <div class="flex flex-col gap-5">
                                    <div class="flex flex-col gap-1">
                                        <x-ui.input
                                            name="title[{{ $code }}]"
                                            :label="__('seo.fields.title')"
                                            :value="$title"
                                            :hint="__('seo.hints.title')"
                                            :maxlength="$titleLimit"
                                            x-model="title"
                                        />
                                        <p
                                            data-seo-counter="title"
                                            dir="ltr"
                                            aria-live="polite"
                                            x-text="title.length + ' / {{ $titleMax }}'"
                                            x-bind:class="title.length > {{ $titleMax }} ? 'text-amber-700' : 'text-stone-500'"
                                            @class(['text-end text-xs tabular-nums', 'text-amber-700' => mb_strlen($title) > $titleMax, 'text-stone-500' => mb_strlen($title) <= $titleMax])
                                        >{{ __('seo.counter', ['count' => mb_strlen($title), 'max' => $titleMax]) }}</p>
                                        <p
                                            data-seo-warning="title"
                                            x-show="title.length > {{ $titleMax }}"
                                            @if (mb_strlen($title) <= $titleMax) x-cloak @endif
                                            class="text-xs text-amber-700"
                                        >{{ __('seo.warnings.title_long', ['max' => $titleMax]) }}</p>
                                    </div>

                                    <div class="flex flex-col gap-1">
                                        <x-ui.textarea
                                            name="description[{{ $code }}]"
                                            :label="__('seo.fields.description')"
                                            :value="$description"
                                            :hint="__('seo.hints.description')"
                                            rows="3"
                                            :maxlength="$descriptionLimit"
                                            x-model="description"
                                        />
                                        <p
                                            data-seo-counter="description"
                                            dir="ltr"
                                            aria-live="polite"
                                            x-text="description.length + ' / {{ $descriptionMax }}'"
                                            x-bind:class="description.length > {{ $descriptionMax }} ? 'text-amber-700' : 'text-stone-500'"
                                            @class(['text-end text-xs tabular-nums', 'text-amber-700' => mb_strlen($description) > $descriptionMax, 'text-stone-500' => mb_strlen($description) <= $descriptionMax])
                                        >{{ __('seo.counter', ['count' => mb_strlen($description), 'max' => $descriptionMax]) }}</p>
                                        <p
                                            data-seo-warning="description"
                                            x-show="description.length > {{ $descriptionMax }}"
                                            @if (mb_strlen($description) <= $descriptionMax) x-cloak @endif
                                            class="text-xs text-amber-700"
                                        >{{ __('seo.warnings.description_long', ['max' => $descriptionMax]) }}</p>
                                    </div>
                                </div>

                                <div class="flex flex-col gap-6">
                                    <div class="flex flex-col gap-2">
                                        <p class="text-sm font-medium text-stone-700">{{ __('seo.preview.title') }}</p>
                                        <div data-search-preview class="flex flex-col gap-1 rounded-lg border border-stone-200 bg-white p-4 shadow-xs" lang="{{ $code }}" dir="{{ $locale->direction() }}">
                                            <p class="truncate text-sm text-stone-600" dir="ltr">{{ $host }}</p>
                                            <p class="truncate text-lg text-sky-800" x-text="title || @js($fallbackTitle)">{{ $title ?: $fallbackTitle }}</p>
                                            <p class="line-clamp-2 text-sm text-stone-600" x-text="description || @js($fallbackDescription)">{{ $description ?: $fallbackDescription }}</p>
                                        </div>
                                        <p class="text-xs text-stone-500">{{ __('seo.preview.note') }}</p>
                                    </div>

                                    <div class="flex flex-col gap-2">
                                        <p class="text-sm font-medium text-stone-700">{{ __('seo.preview.social') }}</p>
                                        <div data-social-preview class="max-w-md overflow-hidden rounded-lg border border-stone-200 bg-white shadow-xs" lang="{{ $code }}" dir="{{ $locale->direction() }}">
                                            <div class="flex aspect-[1.91/1] items-center justify-center bg-stone-100 text-stone-400">
                                                <img
                                                    x-show="image"
                                                    x-bind:src="image"
                                                    @if ($imageUrl) src="{{ $imageUrl }}" @else x-cloak @endif
                                                    alt=""
                                                    class="size-full object-cover"
                                                >
                                                <span x-show="! image" @if ($imageUrl) x-cloak @endif><x-ui.icon name="photo" class="size-8" /></span>
                                            </div>
                                            <div class="flex flex-col gap-0.5 border-t border-stone-200 bg-stone-50 p-3">
                                                <p class="truncate text-xs text-stone-500" dir="ltr">{{ $host }}</p>
                                                <p class="truncate text-sm font-semibold text-stone-900" x-text="title || @js($fallbackTitle)">{{ $title ?: $fallbackTitle }}</p>
                                                <p class="line-clamp-2 text-xs text-stone-600" x-text="description || @js($fallbackDescription)">{{ $description ?: $fallbackDescription }}</p>
                                            </div>
                                        </div>
                                        <p class="text-xs text-stone-500">{{ __('seo.preview.social_note') }}</p>
                                    </div>
                                </div>
                            </div>

                            <fieldset class="flex flex-col gap-3">
                                <legend class="text-sm font-medium text-stone-700">{{ __('seo.fields.image') }}</legend>
                                <p class="text-sm text-stone-500">{{ __('seo.hints.image') }}</p>

                                <div class="grid grid-cols-3 gap-3 sm:grid-cols-5 lg:grid-cols-7">
                                    <label class="{{ $choice }}">
                                        <input type="radio" name="image[{{ $code }}]" value="" class="sr-only" x-on:change="image = @js($profilePhoto)" @checked($value('image', $code) === '')>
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
                                            <input type="radio" name="image[{{ $code }}]" value="{{ $image['uuid'] }}" class="sr-only" x-on:change="image = @js($image['url'])" @checked($value('image', $code) === $image['uuid'])>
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
                        </div>
                    </x-form.locale-panel>
                @endforeach
            </x-form.locale-tabs>
        </x-ui.card>

        <x-ui.card :title="__('seo.site.title')" :description="__('seo.site.description')">
            <div class="flex flex-col gap-6">
                <fieldset class="flex flex-col gap-3">
                    <legend class="text-sm font-medium text-stone-700">{{ __('seo.fields.favicon') }}</legend>
                    <p class="text-sm text-stone-500">{{ __('seo.hints.favicon') }}</p>

                    <div class="grid grid-cols-4 gap-3 sm:grid-cols-6 lg:grid-cols-9">
                        <label class="{{ $choice }}">
                            <input type="radio" name="favicon" value="" class="sr-only" @checked($favicon === '')>
                            <span class="flex aspect-square w-full items-center justify-center rounded-md bg-stone-100 text-stone-400" aria-hidden="true">
                                <x-ui.icon name="globe" class="size-6" />
                            </span>
                            {{ __('seo.no_favicon') }}
                        </label>

                        @foreach ($images as $image)
                            <label class="{{ $choice }}">
                                <input type="radio" name="favicon" value="{{ $image['uuid'] }}" class="sr-only" @checked($favicon === $image['uuid'])>
                                <img src="{{ $image['url'] }}" alt="" class="aspect-square w-full rounded-md object-cover">
                                <span class="w-full truncate" dir="auto">{{ $image['name'] }}</span>
                            </label>
                        @endforeach
                    </div>

                    @if ($images === [])
                        <p class="text-sm text-stone-500">{{ __('seo.hints.no_images') }}</p>
                    @endif
                    <x-ui.error for="favicon" />
                </fieldset>

                <x-ui.input
                    name="google_site_verification"
                    :label="__('seo.fields.verification')"
                    :value="$seo['google_site_verification'] ?? ''"
                    :hint="__('seo.hints.verification')"
                    dir="ltr"
                    autocomplete="off"
                    spellcheck="false"
                />
            </div>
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
