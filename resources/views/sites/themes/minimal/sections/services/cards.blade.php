{{-- Minimal · Services · cards. Lists the catalog's active services ($services, ServiceCard[]). --}}
@if ($services !== [] || $site->preview)
    <section id="{{ $anchor }}" class="px-6 py-16 sm:py-20">
        <div class="mx-auto flex max-w-5xl flex-col gap-8">
            <div class="flex flex-col gap-3">
                @if (filled($content['title'] ?? null))
                    <h2 class="text-3xl font-bold text-stone-900">{{ $content['title'] }}</h2>
                @endif
                @if (filled($content['intro'] ?? null))
                    <p class="max-w-2xl text-lg text-stone-600">{{ $content['intro'] }}</p>
                @endif
            </div>

            @if ($services === [])
                <p class="rounded-lg border border-dashed border-stone-300 p-4 text-stone-500">{{ __('site.preview.no_services', [], $site->locale->value) }}</p>
            @else
                <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($services as $service)
                        <li class="flex flex-col gap-3 rounded-xl border border-stone-200 bg-white p-6 shadow-xs">
                            <h3 class="text-lg font-semibold text-stone-900">{{ $service->name }}</h3>
                            @if (filled($service->summary))
                                <p class="text-stone-600">{{ $service->summary }}</p>
                            @endif
                            @if (($content['show_prices'] ?? false) && filled($service->price))
                                <p class="mt-auto pt-2 font-semibold text-brand-700">{{ $service->price }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endif
