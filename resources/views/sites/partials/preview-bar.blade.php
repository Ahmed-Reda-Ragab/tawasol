{{--
    The owner's bar above a draft preview, in the dashboard's language and direction.
    $website, $languages (list<Locale>), $locale, $theme (Theme shown), $currentTheme (the website's).
    When trying another theme, it offers to apply it.
--}}
@php
    $dashboard = \App\Enums\Locale::current();
    $trying = $theme->key !== $currentTheme->key;
    $query = fn (array $extra): array => ['website' => $website, ...($trying ? ['theme' => $theme->key] : []), ...$extra];
@endphp

<div lang="{{ $dashboard->value }}" dir="{{ $dashboard->direction() }}" class="relative z-50 flex flex-wrap items-center justify-between gap-3 bg-zinc-900 px-4 py-2 font-sans text-sm text-zinc-100">
    <p class="flex items-center gap-2">
        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178ZM15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
        {{ $trying ? __('websites.preview.trying', ['theme' => $theme->name()]) : __('websites.preview.banner') }}
    </p>

    <div class="flex flex-wrap items-center gap-3">
        @if (count($languages) > 1)
            <nav aria-label="{{ __('websites.preview.language') }}" class="flex gap-1">
                @foreach ($languages as $language)
                    <a
                        href="{{ route('websites.preview', $query(['lang' => $language->value])) }}"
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

        @if ($trying)
            <form method="POST" action="{{ route('websites.theme.update', $website) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="theme" value="{{ $theme->key }}">
                <button type="submit" class="rounded-md bg-white px-3 py-1 font-semibold text-zinc-900 hover:bg-zinc-200">{{ __('websites.themes_page.apply') }}</button>
            </form>
            <a href="{{ route('websites.themes', $website) }}" class="font-medium underline-offset-2 hover:underline">{{ __('websites.preview.back_to_themes') }}</a>
        @else
            <a href="{{ route('websites.show', $website) }}" class="font-medium underline-offset-2 hover:underline">{{ __('websites.preview.back') }}</a>
        @endif
    </div>
</div>
