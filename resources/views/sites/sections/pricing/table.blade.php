{{--
    Shared · Pricing, table (P2-05), for every theme without its own. Styled with the theme tokens only.
    One row per plan from PricingSection::viewData: the service with its summary, features and
    "Request this service" link (x-sites.request-service, when the page has a service request
    form) in the first cell, the price in the second. The highlighted row is tinted and carries
    its badge. The table scrolls inside its frame rather than widening the page. Without plans,
    the section is left out except in the preview.
--}}
@php
    $locale = $site->locale->value;
@endphp

@if ($plans !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-4xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />

            @if ($plans === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_pricing', [], $locale) }}</p>
            @else
                <div class="overflow-x-auto rounded-site border border-line">
                    <table class="w-full border-collapse text-start">
                        <thead class="border-b border-line bg-surface">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-start text-sm font-semibold text-muted sm:px-6">{{ __('site.pricing.service', [], $locale) }}</th>
                                <th scope="col" class="px-4 py-3 text-end text-sm font-semibold text-muted sm:px-6">{{ __('site.pricing.price', [], $locale) }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($plans as $plan)
                                <tr @class(['bg-surface' => $plan['highlighted']]) @if ($plan['highlighted']) data-highlighted @endif>
                                    <th scope="row" class="px-4 py-5 text-start align-top font-normal sm:px-6">
                                        <span class="flex flex-col gap-2">
                                            <span class="flex flex-wrap items-center gap-2">
                                                <span class="font-heading text-lg font-semibold text-ink" dir="auto">{{ $plan['name'] }}</span>
                                                @if ($plan['highlighted'])
                                                    <span dir="auto" class="rounded-full bg-primary px-2.5 py-0.5 text-xs font-bold text-on-primary">{{ $badge }}</span>
                                                @endif
                                            </span>
                                            @if (filled($plan['summary']))
                                                <span class="leading-relaxed text-muted" dir="auto">{{ $plan['summary'] }}</span>
                                            @endif
                                            @if ($plan['features'] !== [])
                                                <span role="list" class="flex flex-wrap gap-x-4 gap-y-1.5 text-sm">
                                                    @foreach ($plan['features'] as $feature)
                                                        <span role="listitem" class="inline-flex items-start gap-1.5">
                                                            <svg class="mt-0.5 size-3.5 shrink-0 text-primary" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                                            <span dir="auto">{{ $feature }}</span>
                                                        </span>
                                                    @endforeach
                                                </span>
                                            @endif
                                            @include('sites.sections.pricing.extras', ['plan' => $plan, 'locale' => $locale])
                                            <x-sites.request-service :service-id="$plan['id']" :site="$site" class="mt-1 inline-flex w-fit items-center gap-1.5 text-sm font-semibold text-primary-ink transition hover:gap-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none" />
                                        </span>
                                    </th>
                                    <td class="px-4 py-5 align-top sm:px-6">
                                        <x-sites.price :plan="$plan" :locale="$locale" size="sm" class="items-end text-end whitespace-nowrap" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </x-sites.section>
@endif
