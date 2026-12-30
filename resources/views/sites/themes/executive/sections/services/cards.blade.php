{{-- Executive · Services. Numbered practice areas with a gold top rule. --}}
@if ($services !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-20 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-12">
            <div class="flex flex-col items-center gap-4 text-center">
                @if (filled($content['title'] ?? null))
                    <h2 class="font-heading text-4xl font-bold text-primary">{{ $content['title'] }}</h2>
                @endif
                @if (filled($content['intro'] ?? null))
                    <p class="max-w-2xl text-lg leading-relaxed text-muted">{{ $content['intro'] }}</p>
                @endif
            </div>

            @if ($services === [])
                <p class="rounded-site border border-dashed border-line p-4 text-center text-muted">{{ __('site.preview.no_services', [], $site->locale->value) }}</p>
            @else
                <ul class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($services as $service)
                        <li class="flex flex-col gap-4 border-t-2 border-accent bg-surface p-8 shadow-sm shadow-primary/5">
                            <span class="font-heading text-3xl font-bold text-accent tabular-nums">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <h3 class="font-heading text-2xl font-bold text-primary">{{ $service->name }}</h3>
                            @if (filled($service->summary))
                                <p class="leading-relaxed text-muted">{{ $service->summary }}</p>
                            @endif
                            @if (($content['show_prices'] ?? false) && filled($service->price))
                                <p class="mt-auto border-t border-line pt-4 text-sm font-semibold text-primary-ink">{{ $service->price }}</p>
                            @endif
                            <x-sites.request-service :service-id="$service->id" :site="$site" @class(['mt-auto' => ! (($content['show_prices'] ?? false) && filled($service->price)), 'inline-flex w-fit items-center gap-2 border-b border-accent pb-1 text-sm font-semibold text-primary-ink transition hover:gap-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none']) />
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-sites.section>
@endif
