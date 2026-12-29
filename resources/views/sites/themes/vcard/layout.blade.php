{{--
    vCard: a personal card. The first hero and the first social section form the side column;
    every other section becomes a tab in the main card (Alpine), so the page stays short.

    Tabs are keyed by the section anchors (unique on the page) and labelled with their menu
    labels. Any link to a tab's anchor (the hero's button to #contact, a menu link) opens that tab.
    A floating section (the WhatsApp button) is no tab: it is drawn after the card, on every tab.
    The header's main button ($headerButton, P1-45) ends the row of tabs.
--}}
@php
    $hero = collect($sections)->firstWhere('type', 'hero');
    $social = collect($sections)->firstWhere('type', 'social');
    $floating = collect($sections)->filter(fn ($section): bool => $section->floats())->values();
    $panels = collect($sections)->reject(fn ($section): bool => $section === $hero || $section === $social || $section->floats())->values();
@endphp

<div
    x-data="{
        tab: @js($panels->first()?->anchor),
        anchors: @js($panels->pluck('anchor')->all()),
        open(hash) {
            const anchor = hash.startsWith('#') ? hash.slice(1) : '';

            if (this.anchors.includes(anchor)) {
                this.tab = anchor;
                this.$nextTick(() => document.getElementById(anchor)?.scrollIntoView());
            }
        },
        follow(event) {
            const href = event.target.closest('a')?.getAttribute('href') ?? '';

            if (href.startsWith('#') || href.startsWith('?')) {
                this.open(href.includes('#') ? href.slice(href.indexOf('#')) : '');
            }
        },
    }"
    x-init="open(location.hash)"
    x-on:click="follow($event)"
    class="relative isolate min-h-screen px-4 py-6 sm:px-6 lg:py-14"
>
    <div aria-hidden="true" class="absolute inset-x-0 top-0 -z-10 h-80 bg-linear-to-br from-primary to-accent"></div>
    <div aria-hidden="true" class="absolute inset-x-0 top-0 -z-10 h-80 bg-[radial-gradient(circle_at_1px_1px,rgb(255_255_255/0.18)_1px,transparent_0)] bg-[size:22px_22px]"></div>

    <div class="mx-auto grid max-w-6xl items-start gap-6 lg:grid-cols-[21rem_1fr]">
        @if ($hero)
            <div class="lg:col-start-1 lg:row-start-1">{{ $hero->html }}</div>
        @endif

        <main id="top" class="overflow-hidden rounded-site bg-surface shadow-xl shadow-ink/10 lg:col-start-2 lg:row-span-2 lg:row-start-1">
            @if ($panels->count() > 1 || $headerButton)
                <div class="flex items-end gap-3 border-b border-line px-4 pt-4 sm:px-8">
                    @if ($panels->count() > 1)
                        <nav role="tablist" class="flex min-w-0 flex-1 gap-1 overflow-x-auto">
                            @foreach ($panels as $panel)
                                <button
                                    type="button"
                                    role="tab"
                                    x-on:click="tab = @js($panel->anchor)"
                                    x-bind:aria-selected="tab === @js($panel->anchor)"
                                    x-bind:class="{ 'border-primary text-primary': tab === @js($panel->anchor), 'border-transparent text-muted hover:text-ink': tab !== @js($panel->anchor) }"
                                    @class(['-mb-px shrink-0 border-b-2 px-4 pb-3 text-sm font-bold transition', 'border-primary text-primary' => $loop->first, 'border-transparent text-muted' => ! $loop->first])
                                >{{ $panel->menuLabel }}</button>
                            @endforeach
                        </nav>
                    @else
                        <span class="flex-1"></span>
                    @endif

                    @if ($headerButton)
                        <x-sites.header-button :button="$headerButton" :site="$site" class="mb-3 inline-flex shrink-0 items-center gap-1.5 rounded-full bg-primary px-4 py-1.5 text-xs font-bold text-on-primary shadow-sm shadow-primary/30 transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary" />
                    @endif
                </div>
            @endif

            @foreach ($panels as $panel)
                <div role="tabpanel" x-show="tab === @js($panel->anchor)" @unless ($loop->first) x-cloak @endunless class="p-6 sm:p-10">
                    {{ $panel->html }}
                </div>
            @endforeach
        </main>

        @if ($social)
            <div class="lg:col-start-1 lg:row-start-2">{{ $social->html }}</div>
        @endif
    </div>

    @foreach ($floating as $section)
        {{ $section->html }}
    @endforeach
</div>
