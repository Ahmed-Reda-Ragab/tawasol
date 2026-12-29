{{-- Minimal: a calm, editorial one-page site with a slim sticky header. --}}
<header class="sticky top-0 z-40 border-b border-line/70 bg-page/85 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-6 px-6">
        <a href="#top" class="font-heading text-base font-semibold">{{ $siteName }}</a>

        <nav class="hidden items-center gap-8 text-sm text-muted sm:flex">
            @foreach ($nav as $item)
                <a href="#{{ $item['anchor'] }}" class="transition hover:text-ink">{{ $item['label'] }}</a>
            @endforeach
        </nav>

        @if ($headerButton)
            <x-sites.header-button :button="$headerButton" :site="$site" @class(['inline-flex shrink-0 items-center gap-2 rounded-full border border-line px-4 py-1.5 text-sm font-medium transition hover:border-ink', 'sm:hidden' => $headerButton->inMenu]) />
        @endif
    </div>
</header>

<main id="top">
    @foreach ($sections as $section)
        {{ $section->html }}
    @endforeach
</main>
