{{-- Minimal · Services. A quiet list with prices at the end of each row. --}}
@if ($services !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="scroll-mt-16 px-6 py-16 sm:py-20">
        <div class="mx-auto grid max-w-5xl gap-6 border-t border-line pt-12 md:grid-cols-12 md:gap-10">
            <div class="flex flex-col gap-3 md:col-span-4">
                @if (filled($content['title'] ?? null))
                    <h2 class="font-heading text-sm font-semibold text-primary-ink">{{ $content['title'] }}</h2>
                @endif
                @if (filled($content['intro'] ?? null))
                    <p class="leading-relaxed text-muted">{{ $content['intro'] }}</p>
                @endif
            </div>

            <div class="md:col-span-8">
                @if ($services === [])
                    <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_services', [], $site->locale->value) }}</p>
                @else
                    <ul class="divide-y divide-line border-y border-line">
                        @foreach ($services as $service)
                            <li class="flex flex-col gap-2 py-6 sm:flex-row sm:items-baseline sm:justify-between sm:gap-10">
                                <div class="flex flex-col gap-1.5">
                                    <h3 class="font-heading text-lg font-semibold">{{ $service->name }}</h3>
                                    @if (filled($service->summary))
                                        <p class="leading-relaxed text-muted">{{ $service->summary }}</p>
                                    @endif
                                    <x-sites.request-service :service-id="$service->id" :site="$site" class="mt-1 inline-flex w-fit items-center gap-1.5 text-sm font-medium text-primary-ink underline-offset-4 transition hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary" />
                                </div>
                                @if (($content['show_prices'] ?? false) && filled($service->price))
                                    <p class="shrink-0 font-medium text-primary-ink">{{ $service->price }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </x-sites.section>
@endif
