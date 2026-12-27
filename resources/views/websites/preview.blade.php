{{--
    The owner's draft preview: the website in its own language and direction, under a
    bar in the dashboard's language. Never indexed (layouts/preview and X-Robots-Tag).
--}}
@php($dashboard = \App\Enums\Locale::current())

<x-layouts::preview :locale="$locale" :title="$title">
    <div lang="{{ $dashboard->value }}" dir="{{ $dashboard->direction() }}" class="sticky top-0 z-50 flex flex-wrap items-center justify-between gap-3 bg-stone-900 px-4 py-2 text-sm text-stone-100">
        <p class="flex items-center gap-2">
            <x-ui.icon name="eye" class="size-4" />
            {{ __('websites.preview.banner') }}
        </p>

        <div class="flex flex-wrap items-center gap-3">
            @if (count($languages) > 1)
                <nav aria-label="{{ __('websites.preview.language') }}" class="flex gap-1">
                    @foreach ($languages as $language)
                        <a
                            href="{{ route('websites.preview', ['website' => $website, 'lang' => $language->value]) }}"
                            lang="{{ $language->value }}"
                            @if ($language === $locale) aria-current="page" @endif
                            @class([
                                'rounded-md px-2 py-1',
                                'bg-white/15 font-semibold' => $language === $locale,
                                'hover:bg-white/10' => $language !== $locale,
                            ])
                        >{{ $language->nativeName() }}</a>
                    @endforeach
                </nav>
            @endif

            <a href="{{ route('websites.show', $website) }}" class="font-medium underline-offset-2 hover:underline">{{ __('websites.preview.back') }}</a>
        </div>
    </div>

    <main>
        {{ $body }}
    </main>
</x-layouts::preview>
