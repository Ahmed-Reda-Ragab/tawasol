{{-- Executive: a formal, classic site in navy and gold with serif headings. --}}
<header class="border-b border-line bg-page">
    <div class="h-1 bg-primary"></div>
    <div class="mx-auto flex h-20 max-w-6xl items-center justify-between gap-6 px-6">
        <a href="#top" class="font-heading text-2xl font-bold text-primary">{{ $siteName }}</a>

        <nav class="hidden items-center gap-9 text-sm font-medium md:flex">
            @foreach ($nav as $item)
                <a href="#{{ $item['anchor'] }}" class="border-b border-transparent py-1 transition hover:border-accent hover:text-primary">{{ $item['label'] }}</a>
            @endforeach
        </nav>

        @if ($headerButton)
            <x-sites.header-button :button="$headerButton" :site="$site" @class(['inline-flex shrink-0 items-center gap-2 rounded-site border border-primary px-4 py-2 text-sm font-semibold text-primary transition hover:bg-primary hover:text-on-primary', 'md:hidden' => $headerButton->inMenu]) />
        @endif
    </div>
</header>

<main id="top">
    @foreach ($sections as $section)
        {{ $section->html }}
    @endforeach
</main>
