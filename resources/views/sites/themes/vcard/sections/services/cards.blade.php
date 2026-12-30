{{-- vCard · Services tab. --}}
@if ($services !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="flex flex-col gap-6">
        <div class="flex flex-col gap-3">
            @if (filled($content['title'] ?? null))
                <h2 class="flex flex-col gap-3 font-heading text-3xl font-extrabold">
                    {{ $content['title'] }}
                    <span aria-hidden="true" class="h-1 w-12 rounded-full bg-accent"></span>
                </h2>
            @endif
            @if (filled($content['intro'] ?? null))
                <p class="leading-relaxed text-muted">{{ $content['intro'] }}</p>
            @endif
        </div>

        @if ($services === [])
            <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_services', [], $site->locale->value) }}</p>
        @else
            <ul class="grid gap-4 sm:grid-cols-2">
                @foreach ($services as $service)
                    <li class="flex flex-col gap-3 rounded-site bg-page p-6">
                        <span aria-hidden="true" class="flex size-10 items-center justify-center rounded-xl bg-primary/10 font-heading font-extrabold text-primary">{{ $loop->iteration }}</span>
                        <h3 class="font-heading text-lg font-bold">{{ $service->name }}</h3>
                        @if (filled($service->summary))
                            <p class="text-sm leading-relaxed text-muted">{{ $service->summary }}</p>
                        @endif
                        @if (($content['show_prices'] ?? false) && filled($service->price))
                            <p class="mt-auto text-sm font-bold text-primary-ink">{{ $service->price }}</p>
                        @endif
                        <x-sites.request-service :service-id="$service->id" :site="$site" @class(['mt-auto' => ! (($content['show_prices'] ?? false) && filled($service->price)), 'inline-flex w-fit items-center gap-1.5 text-sm font-bold text-primary-ink transition hover:gap-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none']) />
                    </li>
                @endforeach
            </ul>
        @endif
    </x-sites.section>
@endif
