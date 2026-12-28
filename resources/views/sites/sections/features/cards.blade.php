{{--
    Shared · Features, cards: each point on a card with its icon. Styled with the theme tokens only.
    $features comes from FeaturesSection::viewData(). Without points, the section is left out except in the preview.
--}}
@if ($features !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="@container mx-auto flex max-w-6xl flex-col gap-10">
            @if (filled($content['title'] ?? null) || filled($content['intro'] ?? null))
                <div class="flex max-w-2xl flex-col gap-4">
                    @if (filled($content['title'] ?? null))
                        <h2 class="flex flex-col gap-3 font-heading text-3xl font-bold text-balance sm:text-4xl" dir="auto">
                            {{ $content['title'] }}
                            <span aria-hidden="true" class="h-1 w-12 rounded-site bg-accent"></span>
                        </h2>
                    @endif
                    @if (filled($content['intro'] ?? null))
                        <p class="text-lg leading-relaxed whitespace-pre-line text-muted" dir="auto">{{ $content['intro'] }}</p>
                    @endif
                </div>
            @endif

            @if ($features === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_items', [], $site->locale->value) }}</p>
            @else
                <ul class="grid gap-5 @xl:grid-cols-2 @4xl:grid-cols-3">
                    @foreach ($features as $feature)
                        <li class="flex flex-col gap-4 rounded-site border border-line bg-surface p-6">
                            <span aria-hidden="true" class="flex size-12 items-center justify-center rounded-site bg-primary/10 text-primary">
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
