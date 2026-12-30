{{--
    Shared · Services, icons: a compact list of the active catalog services, each beside an
    icon. The catalog has no icon per service, so every service gets the same neutral mark.
    Styled with the theme tokens only. Without services, the section is left out except in the preview.
    Each service links to the page's service request form when there is one (x-sites.request-service).
--}}
@if ($services !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="@container mx-auto flex max-w-6xl flex-col gap-10">
            <div class="flex max-w-2xl flex-col gap-4">
                @if (filled($content['title'] ?? null))
                    <h2 class="flex flex-col gap-3 font-heading text-3xl font-bold text-balance sm:text-4xl" dir="auto">
                        {{ $content['title'] }}
                        <span aria-hidden="true" class="h-1 w-12 rounded-site bg-accent"></span>
                    </h2>
                @endif
                @if (filled($content['intro'] ?? null))
                    <p class="text-lg leading-relaxed text-muted" dir="auto">{{ $content['intro'] }}</p>
                @endif
            </div>

            @if ($services === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_services', [], $site->locale->value) }}</p>
            @else
                <ul class="grid gap-x-10 gap-y-8 @2xl:grid-cols-2 @5xl:grid-cols-3">
                    @foreach ($services as $service)
                        <li class="flex items-start gap-4">
                            <span aria-hidden="true" class="flex size-11 shrink-0 items-center justify-center rounded-site bg-primary/10 text-primary">
                                <x-ui.icon name="check-circle" class="size-6" />
                            </span>
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <h3 class="font-heading text-lg font-semibold" dir="auto">{{ $service->name }}</h3>
                                @if (filled($service->summary))
                                    <p class="leading-relaxed text-muted" dir="auto">{{ $service->summary }}</p>
                                @endif
                                @if (($content['show_prices'] ?? false) && filled($service->price))
                                    <p class="text-sm font-semibold text-primary-ink">{{ $service->price }}</p>
                                @endif
                                <x-sites.request-service :service-id="$service->id" :site="$site" class="mt-1 inline-flex w-fit items-center gap-1.5 text-sm font-semibold text-primary-ink transition hover:gap-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-sites.section>
@endif
