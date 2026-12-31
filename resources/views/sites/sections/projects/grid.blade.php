{{--
    Shared · Projects, grid (P2-06), for every theme without its own. Styled with the theme tokens only.
    The owner's projects from the profile as cards: the cover (else the first image), the year and
    role, the title, the summary and a link to the project. The image is a ProfileImage with its
    URLs, given to <x-sites.image :image>; it is decorative, since the title follows it. A project
    without images is a card of text. Without projects the section is left out, except in the preview.
--}}
@php
    $locale = $site->locale->value;
    $filterable = count($categories) > 1;
@endphp

@if ($items !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />

            @if ($items === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_projects', [], $locale) }}</p>
            @else
                <div @if ($filterable) x-data="siteCategoryFilter" @endif class="flex flex-col gap-8">
                    @if ($filterable)
                        @include('sites.partials.category-filter', ['categories' => $categories, 'locale' => $locale])
                    @endif

                    <ul role="list" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($items as $project)
                            @php
                                $image = $project->mainImage();
                            @endphp
                            <li data-category="{{ $project->category }}" @if ($filterable) x-show="shows($el.dataset.category)" @endif>
                                <article class="group flex h-full flex-col overflow-hidden rounded-site border border-line bg-surface">
                                    @if ($image !== null)
                                        <div class="aspect-[4/3] overflow-hidden">
                                            <x-sites.image
                                                :image="$image"
                                                alt=""
                                                sizes="(min-width: 1152px) 384px, (min-width: 640px) 50vw, 100vw"
                                                class="size-full object-cover motion-safe:transition motion-safe:duration-500 motion-safe:group-focus-within:scale-105 motion-safe:group-hover:scale-105"
                                            />
                                        </div>
                                    @endif

                                    <div class="flex flex-1 flex-col gap-3 p-5">
                                        @include('sites.partials.project-meta', ['project' => $project, 'locale' => $locale])
                                        <h3 dir="auto" class="font-heading text-lg font-semibold text-balance">{{ $project->title }}</h3>
                                        @if ($project->summary !== null)
                                            <p dir="auto" class="leading-relaxed whitespace-pre-line text-muted">{{ $project->summary }}</p>
                                        @endif
                                        @include('sites.partials.project-case-study', ['project' => $project, 'locale' => $locale])
                                        @include('sites.partials.profile-link', ['url' => $project->link, 'label' => __('site.portfolio.view', [], $locale), 'name' => $project->title, 'locale' => $locale])
                                    </div>
                                </article>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </x-sites.section>
@endif
