{{--
    Shared · FAQ, columns: every question with its answer always shown, in two columns where
    there is room. Styled with the theme tokens only.

    $questions and $jsonLd come from FaqSection::viewData(); the JSON-LD is already escaped
    for a script element. Without questions, the section is left out except in the preview.
--}}
@if ($questions !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="@container mx-auto flex max-w-6xl flex-col gap-12">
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

            @if ($questions === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_items', [], $site->locale->value) }}</p>
            @else
                <dl class="grid gap-x-12 gap-y-10 @3xl:grid-cols-2">
                    @foreach ($questions as $item)
                        <div class="flex flex-col gap-3 border-t border-line pt-6">
                            <dt class="font-heading text-lg font-semibold" dir="auto">{{ $item['question'] }}</dt>
                            @if ($item['answer'] !== '')
                                <dd class="leading-relaxed whitespace-pre-line text-muted" dir="auto">{{ $item['answer'] }}</dd>
                            @endif
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>

        @if ($jsonLd !== null)
            <script type="application/ld+json">{!! $jsonLd !!}</script>
        @endif
    </x-sites.section>
@endif
