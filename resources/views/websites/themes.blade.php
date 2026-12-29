<x-layouts::app
    help="themes-style"
    :title="__('websites.themes_page.title')"
    :breadcrumbs="[['label' => __('websites.title'), 'url' => route('websites.index')], ['label' => $website->name, 'url' => route('websites.show', $website)], ['label' => __('websites.themes_page.title')]]"
>
    <p class="max-w-2xl text-sm text-stone-600">{{ __('websites.themes_page.intro') }}</p>

    <ul class="grid gap-6 md:grid-cols-2">
        @foreach ($themes as $theme)
            @php($isCurrent = $theme->key === $current->key)
            <li @class(['flex flex-col overflow-hidden rounded-xl border bg-white shadow-xs', 'border-brand-500 ring-2 ring-brand-500/20' => $isCurrent, 'border-stone-200' => ! $isCurrent])>
                {{-- A live thumbnail: the preview page at desktop width, scaled to the card. --}}
                <div
                    x-data="{ scale: 0.3 }"
                    x-init="scale = $el.offsetWidth / 1280"
                    x-on:resize.window="scale = $el.offsetWidth / 1280"
                    class="relative aspect-[16/10] overflow-hidden border-b border-stone-200 bg-stone-100"
                >
                    <iframe
                        src="{{ route('websites.preview', ['website' => $website, 'theme' => $theme->key, 'embed' => 1]) }}"
                        title="{{ __('websites.themes_page.frame', ['theme' => $theme->name()]) }}"
                        loading="lazy"
                        tabindex="-1"
                        class="pointer-events-none absolute start-0 top-0 h-[800px] w-[1280px] ltr:origin-top-left rtl:origin-top-right"
                        x-bind:style="`transform: scale(${scale})`"
                        style="transform: scale(0.3)"
                    ></iframe>
                </div>

                <div class="flex flex-1 flex-col gap-4 p-5">
                    <div class="flex flex-col gap-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-semibold text-stone-900">{{ $theme->name() }}</h2>
                            @if ($isCurrent)
                                <x-ui.badge color="brand">{{ __('websites.themes_page.current') }}</x-ui.badge>
                            @endif
                            @if ($theme->premium)
                                <x-ui.badge color="amber" data-premium-theme>{{ __('websites.themes_page.premium') }}</x-ui.badge>
                            @endif
                        </div>
                        <p class="text-sm text-stone-600">{{ $theme->description() }}</p>
                    </div>

                    <div class="mt-auto flex flex-wrap gap-2">
                        @if ($isCurrent)
                            <x-ui.button size="sm" icon="swatch" :href="route('websites.style.edit', $website)">{{ __('style.customize') }}</x-ui.button>
                        @elseif ($theme->premium && ! $premiumUnlocked)
                            <x-ui.button size="sm" variant="secondary" icon="lock" :href="route('billing.plans.index')">{{ __('websites.themes_page.locked') }}</x-ui.button>
                        @else
                            <form method="POST" action="{{ route('websites.theme.update', $website) }}">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="theme" value="{{ $theme->key }}">
                                <x-ui.button type="submit" size="sm">{{ __('websites.themes_page.apply') }}</x-ui.button>
                            </form>
                        @endif
                        <x-ui.button variant="secondary" size="sm" icon="eye" :href="route('websites.preview', ['website' => $website, 'theme' => $theme->key])" target="_blank">
                            {{ __('websites.themes_page.preview') }}
                        </x-ui.button>
                    </div>
                </div>
            </li>
        @endforeach
    </ul>
</x-layouts::app>
