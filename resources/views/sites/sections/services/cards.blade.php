{{--
    Shared · Services, for every theme without its own (plan §5.6). Styled with the theme tokens only.
    Active catalog services as cards; without any, the section is left out except in the preview.
    Each card links to the page's service request form when there is one (x-sites.request-service).
--}}
@if ($services !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-10">
            <div class="flex max-w-2xl flex-col gap-4">
                @if (filled($content['title'] ?? null))
                    <h2 class="flex flex-col gap-3 font-heading text-3xl font-bold text-balance sm:text-4xl">
                        {{ $content['title'] }}
                        <span aria-hidden="true" class="h-1 w-12 rounded-site bg-accent"></span>
                    </h2>
                @endif
                @if (filled($content['intro'] ?? null))
                    <p class="text-lg leading-relaxed text-muted">{{ $content['intro'] }}</p>
                @endif
            </div>

            @if ($services === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_services', [], $site->locale->value) }}</p>
            @else
                <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($services as $service)
                        <li class="flex flex-col gap-3 rounded-site border border-line bg-surface p-6">
                            <h3 class="font-heading text-lg font-semibold">{{ $service->name }}</h3>
                            @if (filled($service->summary))
                                <p class="leading-relaxed text-muted">{{ $service->summary }}</p>
                            @endif
                            @if (($content['show_prices'] ?? false) && filled($service->price))
                                <p class="mt-auto border-t border-line pt-4 text-sm font-semibold text-primary-ink">{{ $service->price }}</p>
                            @endif
                            <x-sites.request-service :service-id="$service->id" :site="$site" @class(['mt-auto' => ! (($content['show_prices'] ?? false) && filled($service->price)), 'inline-flex w-fit items-center gap-1.5 text-sm font-semibold text-primary-ink transition hover:gap-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none']) />
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-sites.section>
@endif
