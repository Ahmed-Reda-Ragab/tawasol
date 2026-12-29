{{--
    Shared · Education, list (P2-04), for every theme without its own. Styled with the theme tokens only.
    One row per degree: the years in a narrow column at the start, the degree, institution, field and
    description beside them (stacked on small screens). Without degrees the section is left out,
    except in the preview.
--}}
@php
    $locale = $site->locale->value;
@endphp

@if ($items !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-5xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />

            @if ($items === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_education', [], $locale) }}</p>
            @else
                <ul role="list" class="flex flex-col divide-y divide-line border-y border-line">
                    @foreach ($items as $degree)
                        @php
                            $end = $degree->endYear !== null && $degree->endYear !== $degree->startYear ? (string) $degree->endYear : null;
                        @endphp
                        <li class="grid gap-2 py-6 md:grid-cols-[13rem_1fr] md:gap-8">
                            <div>
                                @include('sites.partials.profile-period', ['start' => $degree->startYear !== null ? (string) $degree->startYear : null, 'startDate' => (string) $degree->startYear, 'end' => $end, 'endDate' => $end, 'current' => false, 'locale' => $locale])
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <h3 dir="auto" class="font-heading text-lg font-semibold text-balance">{{ $degree->degree }}</h3>
                                @if ($degree->institution !== null || $degree->field !== null)
                                    <p dir="auto" class="font-medium text-muted">{{ implode(' · ', array_filter([$degree->institution, $degree->field])) }}</p>
                                @endif
                                @if ($degree->description !== null)
                                    <p dir="auto" class="mt-1 leading-relaxed whitespace-pre-line text-muted">{{ $degree->description }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-sites.section>
@endif
