{{--
    vCard: a personal card. The hero and social sections form the side column;
    every other section becomes a tab in the main card (Alpine), so the page stays short.
--}}
@php
    $language = $site->locale->value;
    $hero = collect($sections)->firstWhere('type', 'hero');
    $social = collect($sections)->firstWhere('type', 'social');
    $panels = collect($sections)->reject(fn ($section): bool => in_array($section->type, ['hero', 'social'], true))->values();
    $label = fn ($section): string => \Illuminate\Support\Facades\Lang::has('site.nav.'.$section->type, $language)
        ? __('site.nav.'.$section->type, [], $language)
        : __('sections.types.'.$section->type, [], $language);
@endphp

<div x-data="{ tab: @js($panels->first()?->anchor) }" class="relative isolate min-h-screen px-4 py-6 sm:px-6 lg:py-14">
    <div aria-hidden="true" class="absolute inset-x-0 top-0 -z-10 h-80 bg-linear-to-br from-primary to-accent"></div>
    <div aria-hidden="true" class="absolute inset-x-0 top-0 -z-10 h-80 bg-[radial-gradient(circle_at_1px_1px,rgb(255_255_255/0.18)_1px,transparent_0)] bg-[size:22px_22px]"></div>

    <div class="mx-auto grid max-w-6xl items-start gap-6 lg:grid-cols-[21rem_1fr]">
        @if ($hero)
            <div class="lg:col-start-1 lg:row-start-1">{{ $hero->html }}</div>
        @endif

        <main id="top" class="overflow-hidden rounded-site bg-surface shadow-xl shadow-ink/10 lg:col-start-2 lg:row-span-2 lg:row-start-1">
            @if ($panels->count() > 1)
                <nav role="tablist" class="flex gap-1 overflow-x-auto border-b border-line px-4 pt-4 sm:px-8">
                    @foreach ($panels as $panel)
                        <button
                            type="button"
                            role="tab"
                            x-on:click="tab = @js($panel->anchor)"
                            x-bind:aria-selected="tab === @js($panel->anchor)"
                            x-bind:class="tab === @js($panel->anchor) ? 'border-primary text-primary' : 'border-transparent text-muted hover:text-ink'"
                            @class(['-mb-px shrink-0 border-b-2 px-4 pb-3 text-sm font-bold transition', 'border-primary text-primary' => $loop->first, 'border-transparent text-muted' => ! $loop->first])
                        >{{ $label($panel) }}</button>
                    @endforeach
                </nav>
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
</div>
