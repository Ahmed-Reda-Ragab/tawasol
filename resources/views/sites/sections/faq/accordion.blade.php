{{--
    Shared · FAQ, accordion: each question opens its answer with the native <details> element,
    so it works without JavaScript and screen readers announce it as expanded or collapsed.
    The plus mark turns into a cross when open. Styled with the theme tokens only.

    $questions and $jsonLd come from FaqSection::viewData(); the JSON-LD is already escaped
    for a script element. Without questions, the section is left out except in the preview.
--}}
@if ($questions !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-3xl flex-col gap-10">
            @if (filled($content['title'] ?? null) || filled($content['intro'] ?? null))
                <div class="flex flex-col gap-4">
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
                <div class="flex flex-col gap-3">
                    @foreach ($questions as $item)
                        <details class="group rounded-site border border-line bg-surface open:border-primary/40">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 rounded-site px-5 py-4 font-heading text-lg font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary [&::-webkit-details-marker]:hidden">
                                <span dir="auto">{{ $item['question'] }}</span>
                                <span aria-hidden="true" class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                                    <x-ui.icon name="plus" class="size-5 transition-transform group-open:rotate-45 motion-reduce:transition-none" />
                                </span>
                            </summary>
                            @if ($item['answer'] !== '')
                                <p class="px-5 pb-5 leading-relaxed whitespace-pre-line text-muted" dir="auto">{{ $item['answer'] }}</p>
                            @endif
                        </details>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($jsonLd !== null)
            <script type="application/ld+json">{!! $jsonLd !!}</script>
        @endif
    </x-sites.section>
@endif
