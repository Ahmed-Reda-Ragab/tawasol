{{--
    The style panel (P1-08): palette or custom colours, font pair and corners for the
    website's current theme, with a live preview beside the form (below it on phones).
    State: stylePanel (resources/js/style-panel.js). Saving is a normal form submit, so
    the panel also works without JavaScript; the preview then shows the saved style.

    $website, $theme (the current theme with its defaults), $hasStyle (bool),
    $selected (the saved choices), $fontPairs ('default' and the other pairs, by slug),
    $fontAliases (every font the cards show), $fontNames (family names by alias).

    Family names are wrapped in Unicode isolates (FSI…PDI), so a Latin name keeps its
    place inside an Arabic sentence.
--}}
@php
    $old = fn (string $key, string $saved): string => is_string(old($key)) ? old($key) : $saved;
    $config = [
        'palette' => $old('palette', $selected['palette']),
        'primary' => $old('colors.primary', $selected['primary']),
        'accent' => $old('colors.accent', $selected['accent']),
        'fontPair' => $old('font_pair', $selected['font_pair']),
        'radius' => $old('radius', $selected['radius']),
        'background' => $theme->colors['bg'],
        'previewUrl' => route('websites.preview', ['website' => $website, 'embed' => 1]),
        'messages' => [
            'ratio' => __('style.contrast.ratio'),
            'pass' => __('style.contrast.pass'),
            'failPrimary' => __('style.contrast.fail_primary'),
            'failAccent' => __('style.contrast.fail_accent'),
            'invalid' => __('style.contrast.invalid'),
        ],
    ];

    $palettes = ['default' => $theme->colors, ...$theme->palettes];
    $swatchTokens = ['bg', 'surface', 'primary', 'accent', 'ink'];
    $card = 'flex cursor-pointer flex-col gap-3 rounded-lg border border-stone-200 bg-white p-3 hover:border-stone-300 has-checked:border-brand-500 has-checked:ring-2 has-checked:ring-brand-500/20 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-brand-600';
    $fontStack = fn (string $alias): string => "font-family: var(--font-{$alias}), ui-sans-serif, system-ui, sans-serif";
    $fontName = fn (string $alias): string => "\u{2068}".($fontNames[$alias] ?? $alias)."\u{2069}";
@endphp

<x-layouts::app
    :title="__('style.title')"
    :breadcrumbs="[['label' => __('websites.title'), 'url' => route('websites.index')], ['label' => $website->name, 'url' => route('websites.show', $website)], ['label' => __('style.title')]]"
>
    <x-slot:actions>
        <x-ui.button variant="secondary" :href="route('websites.themes', $website)">{{ __('websites.show.change_theme') }}</x-ui.button>
        <x-ui.button variant="secondary" :href="route('websites.preview', $website)" target="_blank" icon="eye">{{ __('style.preview.open') }}</x-ui.button>
    </x-slot:actions>

    @fonts($fontAliases)

    <p class="max-w-3xl text-sm text-stone-600">{{ __('style.intro', ['theme' => $theme->name()]) }}</p>

    <div x-data="stylePanel(@js($config))" class="grid gap-6 lg:grid-cols-2 lg:items-start">
        <form method="POST" action="{{ route('websites.style.update', $website) }}" class="flex flex-col gap-6">
            @csrf
            @method('PUT')

            <x-ui.card :title="__('style.palettes.title')" :description="__('style.palettes.intro')">
                <fieldset class="flex flex-col gap-4">
                    <legend class="sr-only">{{ __('style.palettes.title') }}</legend>

                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($palettes as $slug => $colors)
                            <label class="{{ $card }}" data-palette="{{ $slug }}">
                                <input type="radio" name="palette" value="{{ $slug }}" x-model="palette" class="sr-only" @checked($config['palette'] === $slug)>
                                <span aria-hidden="true" class="flex h-10 overflow-hidden rounded-md border border-stone-200">
                                    @foreach ($swatchTokens as $token)
                                        <span class="flex-1" style="background-color: {{ $colors[$token] }}"></span>
                                    @endforeach
                                </span>
                                <span class="flex flex-wrap items-center justify-between gap-2 text-sm font-medium text-stone-800">
                                    {{ $slug === 'default' ? __('style.palettes.default') : $theme->paletteName($slug) }}
                                    @if ($slug === 'default')
                                        <x-ui.badge>{{ __('style.theme_default') }}</x-ui.badge>
                                    @endif
                                </span>
                            </label>
                        @endforeach

                        <label class="{{ $card }}" data-palette="custom">
                            <input type="radio" name="palette" value="custom" x-model="palette" class="sr-only" @checked($config['palette'] === 'custom')>
                            <span aria-hidden="true" class="flex h-10 overflow-hidden rounded-md border border-stone-200">
                                <span class="flex-1" x-bind:style="swatchStyle(primary, onPrimary())"></span>
                                <span class="flex-1" x-bind:style="swatchStyle(accent, '')"></span>
                                <span class="flex flex-1 items-center justify-center bg-stone-50 text-stone-400">
                                    <x-ui.icon name="swatch" class="size-5" />
                                </span>
                            </span>
                            <span class="text-sm font-medium text-stone-800">{{ __('style.palettes.custom') }}</span>
                        </label>
                    </div>

                    <x-ui.error for="palette" />

                    <div x-show="palette === 'custom'" class="flex flex-col gap-4 rounded-lg border border-stone-200 bg-stone-50 p-4">
                        <div class="flex flex-col gap-1 text-sm">
                            <p class="text-stone-600">{{ __('style.palettes.custom_intro') }}</p>
                            <p id="custom-colors-hint" class="text-stone-500">{{ __('style.palettes.hex_hint') }}</p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach (['primary' => 'primaryRatio', 'accent' => 'accentRatio'] as $token => $ratio)
                                <div class="flex flex-col gap-2">
                                    <x-ui.input
                                        :name="'colors['.$token.']'"
                                        :label="__('style.fields.'.$token)"
                                        :value="$config[$token]"
                                        x-model="{{ $token }}"
                                        dir="ltr"
                                        maxlength="7"
                                        autocomplete="off"
                                        spellcheck="false"
                                    />
                                    <div class="flex items-center gap-2">
                                        <label for="{{ $token }}-picker" class="sr-only">{{ __('style.palettes.'.$token.'_picker') }}</label>
                                        <input
                                            type="color"
                                            id="{{ $token }}-picker"
                                            value="{{ $config[$token] }}"
                                            x-model="{{ $token }}"
                                            class="h-9 w-14 cursor-pointer rounded-md border border-stone-300 bg-white p-1 focus-visible:outline-2 focus-visible:outline-brand-600"
                                        >
                                        <p class="flex flex-wrap items-center gap-x-2 text-sm" aria-live="polite">
                                            <span class="text-stone-600">{{ __('style.contrast.'.$token) }}</span>
                                            <span dir="ltr" class="font-medium text-stone-900 tabular-nums" x-text="ratioText({{ $ratio }}())"></span>
                                            <span
                                                x-cloak
                                                x-show="{{ $ratio }}() !== null"
                                                x-bind:class="{{ $token }}Passes() ? 'text-emerald-700' : 'text-red-700'"
                                                x-text="{{ $token }}Passes() ? messages.pass : messages.{{ $token === 'primary' ? 'failPrimary' : 'failAccent' }}"
                                            ></span>
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </fieldset>
            </x-ui.card>

            <x-ui.card :title="__('style.fonts.title')" :description="__('style.fonts.intro')">
                <fieldset class="flex flex-col gap-4">
                    <legend class="sr-only">{{ __('style.fonts.title') }}</legend>

                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($fontPairs as $slug => $pair)
                            <label class="{{ $card }}" data-font-pair="{{ $slug }}">
                                <input type="radio" name="font_pair" value="{{ $slug }}" x-model="fontPair" class="sr-only" @checked($config['fontPair'] === $slug)>
                                <span lang="ar" dir="rtl" class="text-lg font-semibold text-stone-900" style="{{ $fontStack($pair['heading']) }}">{{ __('style.fonts.sample_ar') }}</span>
                                <span lang="en" dir="ltr" class="text-sm text-stone-700" style="{{ $fontStack($pair['body']) }}">{{ __('style.fonts.sample_en') }}</span>
                                <span class="flex flex-wrap items-center justify-between gap-2 text-xs text-stone-500">
                                    {{ __('style.fonts.pair', ['heading' => $fontName($pair['heading']), 'body' => $fontName($pair['body'])]) }}
                                    @if ($slug === 'default')
                                        <x-ui.badge>{{ __('style.theme_default') }}</x-ui.badge>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>

                    <x-ui.error for="font_pair" />
                </fieldset>
            </x-ui.card>

            <x-ui.card :title="__('style.radius.title')" :description="__('style.radius.intro')">
                <fieldset class="flex flex-col gap-4">
                    <legend class="sr-only">{{ __('style.radius.title') }}</legend>

                    <div class="grid grid-cols-3 gap-3">
                        @foreach ($theme->radii as $name => $value)
                            <label class="{{ $card }} items-center text-center" data-radius="{{ $name }}">
                                <input type="radio" name="radius" value="{{ $name }}" x-model="radius" class="sr-only" @checked($config['radius'] === $name)>
                                <span aria-hidden="true" class="h-10 w-16 border-2 border-stone-400 bg-stone-100" style="border-radius: {{ $value }}"></span>
                                <span class="text-sm font-medium text-stone-800">{{ __('style.radius.'.$name) }}</span>
                                @if ($name === $theme->radiusName())
                                    <x-ui.badge>{{ __('style.theme_default') }}</x-ui.badge>
                                @endif
                            </label>
                        @endforeach
                    </div>

                    <x-ui.error for="radius" />
                </fieldset>
            </x-ui.card>

            <div class="flex flex-wrap items-center justify-end gap-3">
                @if ($hasStyle)
                    <p id="style-reset-hint" class="me-auto text-sm text-stone-500">{{ __('style.reset_hint') }}</p>
                    <x-ui.button variant="secondary" type="submit" form="reset-style-form" aria-describedby="style-reset-hint">{{ __('style.reset') }}</x-ui.button>
                @endif
                <x-ui.button type="submit">{{ __('style.save') }}</x-ui.button>
            </div>
        </form>

        <section class="flex flex-col gap-3 lg:sticky lg:top-20" aria-labelledby="style-preview-title">
            <div class="flex flex-col gap-1">
                <h2 id="style-preview-title" class="text-base font-semibold text-stone-900">{{ __('style.preview.title') }}</h2>
                <p class="text-sm text-stone-500">{{ __('style.preview.intro') }}</p>
            </div>

            <div class="h-[70dvh] overflow-hidden rounded-xl border border-stone-200 bg-stone-100 lg:h-[calc(100dvh-12rem)]">
                <iframe
                    x-ref="preview"
                    src="{{ $config['previewUrl'] }}"
                    title="{{ __('style.preview.frame', ['website' => $website->name]) }}"
                    class="size-full border-0 bg-white"
                ></iframe>
            </div>
        </section>
    </div>

    <form id="reset-style-form" method="POST" action="{{ route('websites.style.destroy', $website) }}" class="hidden">
        @csrf
        @method('DELETE')
    </form>
</x-layouts::app>
