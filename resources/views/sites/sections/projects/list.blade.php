{{--
    Shared · Projects, list (P2-06), for every theme without its own. Styled with the theme tokens only.
    One row per project: its images beside its text, the images switching sides from row to row (the
    source order stays images then text; only the layout alternates, and it mirrors in RTL). The
    cover is large and the other images are thumbnails; each links to its full size and opens in the
    project's own <x-sites.lightbox>. Images are ProfileImage DTOs given to <x-sites.image :image>.
    Without projects the section is left out, except in the preview.
--}}
@php
    $locale = $site->locale->value;
    $filterable = count($categories) > 1;
@endphp

@if ($items !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-12">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />

            @if ($items === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_projects', [], $locale) }}</p>
            @else
                <div @if ($filterable) x-data="siteCategoryFilter" @endif class="flex flex-col gap-8">
                    @if ($filterable)
                        @include('sites.partials.category-filter', ['categories' => $categories, 'locale' => $locale])
                    @endif

                    <ul role="list" class="flex flex-col gap-12 sm:gap-16">
                        @foreach ($items as $project)
                            @php
                                $images = array_values(array_filter([$project->cover, ...$project->images]));
                                $link = 'block overflow-hidden rounded-site focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';
                            @endphp
                            <li data-category="{{ $project->category }}" @if ($filterable) x-show="shows($el.dataset.category)" @endif class="grid items-start gap-6 md:grid-cols-2 md:gap-12">
                                @if ($images !== [])
                                    <x-sites.lightbox :locale="$locale" @class(['flex flex-col gap-3', 'md:order-last' => $loop->even])>
                                        <a href="{{ $images[0]->full }}" data-lightbox-item data-caption="{{ $project->title }}" x-on:click.prevent="openImage($el)" class="{{ $link }}">
                                            <x-sites.image :image="$images[0]" :alt="__('site.profile.image_alt', ['title' => $project->title, 'position' => 1], $locale)" sizes="(min-width: 1152px) 552px, (min-width: 768px) 50vw, 100vw" class="aspect-[4/3] w-full object-cover" />
                                        </a>
                                        @if (count($images) > 1)
                                            <div class="grid grid-cols-3 gap-3 sm:grid-cols-5 md:grid-cols-3 lg:grid-cols-5">
                                                @foreach (array_slice($images, 1) as $image)
                                                    <a href="{{ $image->full }}" data-lightbox-item data-caption="{{ $project->title }}" x-on:click.prevent="openImage($el)" class="{{ $link }}">
                                                        <x-sites.image :image="$image" :alt="__('site.profile.image_alt', ['title' => $project->title, 'position' => $loop->iteration + 1], $locale)" sizes="120px" class="aspect-square w-full object-cover" />
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </x-sites.lightbox>
                                @endif

                                <div @class(['flex flex-col gap-3', 'md:col-span-2 md:max-w-3xl' => $images === []])>
                                    @include('sites.partials.project-meta', ['project' => $project, 'locale' => $locale])
                                    <h3 dir="auto" class="font-heading text-2xl font-semibold text-balance">{{ $project->title }}</h3>
                                    @if ($project->summary !== null)
                                        <p dir="auto" class="text-lg leading-relaxed whitespace-pre-line text-muted">{{ $project->summary }}</p>
                                    @endif
                                    @include('sites.partials.project-case-study', ['project' => $project, 'locale' => $locale])
                                    @include('sites.partials.profile-link', ['url' => $project->link, 'label' => __('site.portfolio.view', [], $locale), 'name' => $project->title, 'locale' => $locale])
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </x-sites.section>
@endif
