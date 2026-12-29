{{--
    Shared · Process, cards (P2-19), for every theme without its own. Styled with the theme tokens only.
    Each step on a card: its icon, its number, its title and its text, in reading order. Without
    steps, the section is left out except in the preview.
--}}
@php
    $locale = $site->locale->value;
    $columns = match (count($steps)) {
        2, 4 => 'sm:grid-cols-2',
        default => 'sm:grid-cols-2 lg:grid-cols-3',
    };
@endphp

@if ($steps !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />

            @if ($steps === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_items', [], $locale) }}</p>
            @else
                <ol class="grid gap-5 {{ $columns }}">
                    @foreach ($steps as $step)
                        <li data-step class="flex flex-col gap-4 rounded-site border border-line bg-surface p-6">
                            <div class="flex items-center justify-between gap-4">
                                <span aria-hidden="true" class="flex size-12 items-center justify-center rounded-site bg-primary/10 text-primary">
                                    <x-ui.icon :name="$step['icon']" class="size-6" />
                                </span>
                                <span class="font-heading text-3xl font-bold text-accent-ink" aria-hidden="true"><bdi>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</bdi></span>
                            </div>
                            <h3 class="font-heading text-lg font-semibold">
                                <span class="sr-only">{{ __('site.process.step', ['number' => $loop->iteration], $locale) }}:</span>
                                <span dir="auto">{{ $step['title'] }}</span>
                            </h3>
                            @if ($step['text'] !== '')
                                <p class="leading-relaxed whitespace-pre-line text-muted" dir="auto">{{ $step['text'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </x-sites.section>
@endif
