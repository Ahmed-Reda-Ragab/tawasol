{{--
    Shared · Pricing, cards (P2-05), for every theme without its own. Styled with the theme tokens only.
    One card per plan from PricingSection::viewData: its name, summary, price and features; the
    highlighted plan is framed in the primary colour under its badge. Each card asks for its
    service when the page has a service request form (x-sites.request-service). Without plans,
    the section is left out except in the preview.
--}}
@php
    $locale = $site->locale->value;
    $columns = match (count($plans)) {
        1 => 'mx-auto w-full max-w-sm',
        2, 4 => 'mx-auto w-full max-w-4xl sm:grid-cols-2',
        default => 'sm:grid-cols-2 lg:grid-cols-3',
    };
@endphp

@if ($plans !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-12">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" align="center" />

            @if ($plans === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_pricing', [], $locale) }}</p>
            @else
                <ul class="grid items-stretch gap-6 pt-3 {{ $columns }}">
                    @foreach ($plans as $plan)
                        <li
                            @class([
                                'relative flex flex-col gap-6 rounded-site border bg-surface p-6 lg:p-7',
                                'border-primary ring-1 ring-primary shadow-lg' => $plan['highlighted'],
                                'border-line' => ! $plan['highlighted'],
                            ])
                            @if ($plan['highlighted']) data-highlighted @endif
                        >
                            @if ($plan['highlighted'])
                                <span dir="auto" class="absolute -top-3 start-6 rounded-full bg-primary px-3 py-1 text-xs font-bold text-on-primary shadow-sm">{{ $badge }}</span>
                            @endif

                            @if ($plan['image'] !== null)
                                <x-sites.image :image="$plan['image']" alt="" sizes="(min-width: 1024px) 24rem, 100vw" class="aspect-[16/10] w-full rounded-site object-cover" />
                            @endif

                            <div class="flex flex-col gap-2">
                                <h3 class="font-heading text-xl font-semibold" dir="auto">{{ $plan['name'] }}</h3>
                                @if (filled($plan['summary']))
                                    <p class="leading-relaxed text-muted" dir="auto">{{ $plan['summary'] }}</p>
                                @endif
                            </div>

                            <x-sites.price :plan="$plan" :locale="$locale" class="border-y border-line py-5" />

                            @if ($plan['features'] !== [])
                                <ul class="flex flex-col gap-3">
                                    @foreach ($plan['features'] as $feature)
                                        <li class="flex items-start gap-2.5">
                                            <svg class="mt-1 size-4 shrink-0 text-primary" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                            <span class="leading-relaxed" dir="auto">{{ $feature }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            @include('sites.sections.pricing.extras', ['plan' => $plan, 'locale' => $locale])

                            <x-sites.request-service
                                :service-id="$plan['id']"
                                :site="$site"
                                @class([
                                    'mt-auto inline-flex items-center justify-center gap-2 rounded-site px-5 py-3 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none',
                                    'site-button bg-primary text-on-primary hover:opacity-90' => $plan['highlighted'],
                                    'site-button-secondary border border-line text-ink hover:border-primary hover:text-primary-ink' => ! $plan['highlighted'],
                                ])
                            />
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-sites.section>
@endif
