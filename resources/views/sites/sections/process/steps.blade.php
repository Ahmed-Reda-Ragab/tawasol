{{--
    Shared · Process, steps (P2-19), for every theme without its own. Styled with the theme tokens only.
    Numbered steps joined by a line: down the start side on small screens, across the row on
    large ones, from each step's number toward the next; each title has the step's icon. The
    line is placed with logical properties, so it runs the other way in Arabic. Up to four
    steps share a row; a step that ends a row draws no line. Without steps, the section is
    left out except in the preview.
--}}
@php
    $locale = $site->locale->value;
    $count = count($steps);
    $perRow = min(max($count, 1), 4);
    $columns = [1 => '', 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3', 4 => 'lg:grid-cols-4'][$perRow];
@endphp

@if ($steps !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-12">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />

            @if ($steps === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_items', [], $locale) }}</p>
            @else
                <ol class="grid gap-x-8 gap-y-10 {{ $columns }}">
                    @foreach ($steps as $step)
                        <li
                            data-step
                            @class([
                                'relative flex gap-5 lg:flex-col lg:gap-4',
                                'before:absolute before:start-7 before:top-16 before:-bottom-8 before:w-px before:bg-line lg:before:hidden' => ! $loop->last,
                                'lg:after:absolute lg:after:top-7 lg:after:start-17 lg:after:-end-7 lg:after:h-px lg:after:bg-line' => ! $loop->last && $loop->iteration % $perRow !== 0,
                            ])
                        >
                            <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-primary font-heading text-xl font-bold text-on-primary">
                                <bdi>{{ $loop->iteration }}</bdi>
                            </span>

                            <div class="flex min-w-0 flex-col gap-2 pt-1 lg:pt-0">
                                <h3 class="flex items-center gap-2 font-heading text-lg font-semibold">
                                    <x-ui.icon :name="$step['icon']" class="size-5 shrink-0 text-primary" />
                                    <span dir="auto">{{ $step['title'] }}</span>
                                </h3>
                                @if ($step['text'] !== '')
                                    <p class="leading-relaxed whitespace-pre-line text-muted" dir="auto">{{ $step['text'] }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </x-sites.section>
@endif
