{{--
    Shared · Portfolio, list (P1-34), for every theme without its own. Styled with the theme tokens only.
    One row per project, image and text side by side, the image switching sides from row to row.
    The source order is always image then text; only the layout alternates, and it mirrors in RTL.
    A missing image is an upload placeholder in the preview; on public pages the row shows its text.
--}}
@php
    $locale = $site->locale->value;
@endphp

@if ($projects !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-12">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />

            @if ($projects === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.portfolio.empty', [], $locale) }}</p>
            @else
                <ul role="list" class="flex flex-col gap-12 sm:gap-16">
                    @foreach ($projects as $project)
                        @php
                            $hasImage = $project['image'] !== null || $site->preview;
                        @endphp
                        <li class="grid items-center gap-6 md:grid-cols-2 md:gap-12">
                            @if ($hasImage)
                                <div @class(['overflow-hidden rounded-site', 'md:order-last' => $loop->even])>
                                    <x-sites.image
                                        :uuid="$project['uuid']"
                                        :alt="$project['alt']"
                                        sizes="(min-width: 1152px) 552px, (min-width: 768px) 50vw, 100vw"
                                        :preview="$site->preview"
                                        class="aspect-[4/3] w-full object-cover"
                                    />
                                </div>
                            @endif

                            <div @class(['flex flex-col gap-3', 'md:col-span-2 md:max-w-3xl' => ! $hasImage])>
                                @if ($project['category'] !== '')
                                    <p dir="auto" class="text-xs font-semibold tracking-wide text-accent-ink uppercase">{{ $project['category'] }}</p>
                                @endif
                                @if ($project['title'] !== '')
                                    <h3 dir="auto" class="font-heading text-2xl font-semibold text-balance">{{ $project['title'] }}</h3>
                                @endif
                                @if ($project['text'] !== '')
                                    <p dir="auto" class="text-lg leading-relaxed whitespace-pre-line text-muted">{{ $project['text'] }}</p>
                                @endif

                                @include('sites.partials.project-link', ['project' => $project, 'locale' => $locale])
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-sites.section>
@endif
