{{-- Modern · Services. Numbered cards that light up on hover. --}}
@if ($services !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="scroll-mt-24 px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-12">
            <div class="flex max-w-2xl flex-col gap-4">
                @if (filled($content['title'] ?? null))
                    <h2 class="font-heading text-4xl font-bold sm:text-5xl">{{ $content['title'] }}</h2>
                @endif
                @if (filled($content['intro'] ?? null))
                    <p class="text-lg leading-relaxed text-muted">{{ $content['intro'] }}</p>
                @endif
            </div>

            @if ($services === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_services', [], $site->locale->value) }}</p>
            @else
                <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($services as $service)
                        <li class="group relative flex flex-col gap-4 overflow-hidden rounded-site border border-line bg-surface p-7 transition hover:-translate-y-1 hover:border-primary/60">
                            <div aria-hidden="true" class="absolute -end-16 -top-16 size-40 rounded-full bg-primary/0 blur-2xl transition group-hover:bg-primary/25"></div>
                            <span class="font-heading text-sm font-semibold text-accent-ink tabular-nums">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <h3 class="font-heading text-xl font-semibold">{{ $service->name }}</h3>
                            @if (filled($service->summary))
                                <p class="leading-relaxed text-muted">{{ $service->summary }}</p>
                            @endif
                            @if (($content['show_prices'] ?? false) && filled($service->price))
                                <p class="mt-auto w-fit rounded-full border border-line bg-page px-4 py-1.5 text-sm font-semibold">{{ $service->price }}</p>
                            @endif
                            <x-sites.request-service :service-id="$service->id" :site="$site" @class(['mt-auto' => ! (($content['show_prices'] ?? false) && filled($service->price)), 'relative inline-flex w-fit items-center gap-2 rounded-full bg-primary px-5 py-2 text-sm font-semibold text-on-primary transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary']) />
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-sites.section>
@endif
