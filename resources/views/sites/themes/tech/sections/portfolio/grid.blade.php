{{--
    Tech · Portfolio, grid (P1-34): raised project cards. Over a project image, the caption (category
    and title) sits on a gradient of the text colour; on a device that can hover it rests low with the
    category hidden and slides up on hover or keyboard focus (.tech-caption in resources/css/sites/tech.css).
    On touch screens it is always shown, and the title is never hidden. With two or more categories,
    chips filter the cards (siteCategoryFilter); without JS every card shows. A missing image is an
    upload placeholder in the preview; on public pages the card shows its text.
--}}
@php
    $locale = $site->locale->value;
    $filterable = count($categories) > 1;
    $chip = 'rounded-site border border-line bg-page px-4 py-2 text-sm font-medium transition hover:border-primary hover:text-primary-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary aria-pressed:border-primary aria-pressed:bg-primary aria-pressed:text-on-primary';
@endphp

@if ($projects !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />

            @if ($projects === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.portfolio.empty', [], $locale) }}</p>
            @else
                <div @if ($filterable) x-data="siteCategoryFilter" @endif class="flex flex-col gap-8">
                    @if ($filterable)
                        <div role="group" aria-label="{{ __('site.portfolio.filter', [], $locale) }}" hidden x-bind:hidden="false" class="flex flex-wrap gap-2">
                            <button type="button" data-category="" x-on:click="choose($el.dataset.category)" x-bind:aria-pressed="isActive($el.dataset.category).toString()" class="{{ $chip }}">{{ __('site.portfolio.all', [], $locale) }}</button>
                            @foreach ($categories as $category)
                                <button type="button" data-category="{{ $category }}" x-on:click="choose($el.dataset.category)" x-bind:aria-pressed="isActive($el.dataset.category).toString()" dir="auto" class="{{ $chip }}">{{ $category }}</button>
                            @endforeach
                        </div>
                    @endif

                    <ul role="list" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($projects as $project)
                            @php
                                $overlay = $project['image'] !== null && ($project['title'] !== '' || $project['category'] !== '');
                                $hasBody = $project['text'] !== '' || $project['url'] !== null || ! $overlay;
                            @endphp
                            <li data-category="{{ $project['category'] }}" @if ($filterable) x-show="shows($el.dataset.category)" @endif>
                                <article class="group flex h-full flex-col overflow-hidden rounded-site border border-line bg-surface shadow-lg shadow-ink/5 transition hover:border-primary/40 focus-within:border-primary/40 motion-safe:hover:-translate-y-1">
                                    @if ($project['image'] !== null || $site->preview)
                                        <div class="relative aspect-[4/3] overflow-hidden">
                                            <x-sites.image
                                                :uuid="$project['uuid']"
                                                :alt="$project['alt']"
                                                sizes="(min-width: 1152px) 384px, (min-width: 640px) 50vw, 100vw"
                                                :preview="$site->preview"
                                                class="size-full object-cover motion-safe:transition motion-safe:duration-500 motion-safe:group-focus-within:scale-105 motion-safe:group-hover:scale-105"
                                            />

                                            @if ($overlay)
                                                <div class="pointer-events-none absolute inset-0 flex flex-col justify-end overflow-hidden bg-linear-to-t from-ink/90 via-ink/25 to-transparent p-5 text-page">
                                                    <div class="tech-caption flex flex-col items-start gap-2">
                                                        @if ($project['category'] !== '')
                                                            <p dir="auto" class="tech-caption-extra rounded-full border border-page/30 bg-page/10 px-3 py-1 text-xs font-semibold">{{ $project['category'] }}</p>
                                                        @endif
                                                        @if ($project['title'] !== '')
                                                            <h3 dir="auto" class="font-heading text-lg font-semibold text-balance">{{ $project['title'] }}</h3>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @endif

                                    @if ($hasBody)
                                        <div class="flex flex-1 flex-col gap-3 p-6">
                                            @if (! $overlay && $project['category'] !== '')
                                                <p dir="auto" class="text-xs font-semibold tracking-wide text-primary-ink uppercase">{{ $project['category'] }}</p>
                                            @endif
                                            @if (! $overlay && $project['title'] !== '')
                                                <h3 dir="auto" class="font-heading text-lg font-semibold text-balance">{{ $project['title'] }}</h3>
                                            @endif
                                            @if ($project['text'] !== '')
                                                <p dir="auto" class="leading-relaxed whitespace-pre-line text-muted">{{ $project['text'] }}</p>
                                            @endif

                                            @include('sites.partials.project-link', ['project' => $project, 'locale' => $locale])
                                        </div>
                                    @endif
                                </article>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </x-sites.section>
@endif
