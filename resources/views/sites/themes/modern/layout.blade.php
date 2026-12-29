{{-- Modern: a dark, bold one-page site with glowing gradients and a floating header. --}}
<div class="relative isolate overflow-x-clip">
    <header class="sticky top-0 z-40 px-4 pt-4">
        <div class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-6 rounded-full border border-line bg-surface/70 ps-5 pe-2 backdrop-blur-xl">
            <a href="#top" class="flex items-center gap-2 font-heading font-semibold">
                <span class="size-2.5 rounded-full bg-linear-to-br from-primary to-accent"></span>
                {{ $siteName }}
            </a>

            <nav class="hidden items-center gap-1 text-sm text-muted md:flex">
                @foreach ($nav as $item)
                    <a href="#{{ $item['anchor'] }}" class="rounded-full px-4 py-2 transition hover:bg-white/5 hover:text-ink">{{ $item['label'] }}</a>
                @endforeach
            </nav>

            @if ($headerButton)
                <x-sites.header-button :button="$headerButton" :site="$site" class="inline-flex shrink-0 items-center gap-2 rounded-full bg-ink px-5 py-2 text-sm font-semibold text-page transition hover:opacity-90" />
            @else
                <span></span>
            @endif
        </div>
    </header>

    <main id="top">
        @foreach ($sections as $section)
            {{ $section->html }}
        @endforeach
    </main>
</div>
