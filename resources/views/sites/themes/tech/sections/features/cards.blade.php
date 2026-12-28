{{--
    Tech · Features, cards: raised cards, each with its icon in a tinted circle and a primary-to-accent
    rule along the top that mirrors in RTL. $features comes from FeaturesSection::viewData().

    Without a title or introduction the section is marked tech-overlap: right after a Tech hero in
    the default tone, the cards then ride up over the hero's angled edge (resources/css/sites/tech.css).
    Without points, the section is left out except in the preview.
--}}
@php
    $hasHeading = filled($content['title'] ?? null) || filled($content['intro'] ?? null);
@endphp

@if ($features !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" @class(['px-6 py-16 sm:py-24', 'tech-overlap' => ! $hasHeading])>
        <div class="@container mx-auto flex max-w-6xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />

            @if ($features === [])
                <p class="rounded-site border border-dashed border-line bg-surface p-4 text-muted">{{ __('site.preview.no_items', [], $site->locale->value) }}</p>
            @else
                <ul class="grid gap-6 @xl:grid-cols-2 @4xl:grid-cols-3">
                    @foreach ($features as $feature)
                        <li class="group relative flex flex-col gap-4 overflow-hidden rounded-site border border-line bg-surface p-7 shadow-xl shadow-ink/5 transition motion-safe:hover:-translate-y-1 hover:border-primary/40">
                            <span aria-hidden="true" class="absolute inset-x-0 top-0 h-1 bg-linear-to-r from-primary to-accent rtl:bg-linear-to-l"></span>
                            <span aria-hidden="true" class="flex size-14 items-center justify-center rounded-full bg-primary/10 text-primary ring-8 ring-primary/5 transition group-hover:bg-primary group-hover:text-on-primary">
                                <x-ui.icon :name="$feature['icon']" class="size-6" />
                            </span>
                            @if ($feature['title'] !== '')
                                <h3 class="font-heading text-lg font-semibold" dir="auto">{{ $feature['title'] }}</h3>
                            @endif
                            @if ($feature['text'] !== '')
                                <p class="leading-relaxed whitespace-pre-line text-muted" dir="auto">{{ $feature['text'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-sites.section>
@endif
