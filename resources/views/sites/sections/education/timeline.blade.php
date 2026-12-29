{{--
    Shared · Education, timeline (P2-04), for every theme without its own. Styled with the theme tokens only.
    The owner's degrees from the profile, in their order, along a line on the start side. Without
    degrees the section is left out, except in the preview.
--}}
@php
    $locale = $site->locale->value;
@endphp

@if ($items !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-4xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />

            @if ($items === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_education', [], $locale) }}</p>
            @else
                <ol role="list" class="flex flex-col gap-10 border-s-2 border-line ps-6 sm:ps-8">
                    @foreach ($items as $degree)
                        @php
                            $end = $degree->endYear !== null && $degree->endYear !== $degree->startYear ? (string) $degree->endYear : null;
                        @endphp
                        <li class="relative flex flex-col gap-2">
                            <span aria-hidden="true" class="absolute -start-[31px] top-1 size-3 rounded-full bg-accent ring-4 ring-page sm:-start-[39px]"></span>
                            @include('sites.partials.profile-period', ['start' => $degree->startYear !== null ? (string) $degree->startYear : null, 'startDate' => (string) $degree->startYear, 'end' => $end, 'endDate' => $end, 'current' => false, 'locale' => $locale])
                            <h3 dir="auto" class="font-heading text-xl font-semibold text-balance">{{ $degree->degree }}</h3>
                            @if ($degree->institution !== null || $degree->field !== null)
                                <p dir="auto" class="font-medium text-muted">{{ implode(' · ', array_filter([$degree->institution, $degree->field])) }}</p>
                            @endif
                            @if ($degree->description !== null)
                                <p dir="auto" class="leading-relaxed whitespace-pre-line text-muted">{{ $degree->description }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </x-sites.section>
@endif
