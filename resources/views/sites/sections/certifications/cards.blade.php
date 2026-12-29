{{--
    Shared · Certifications, cards (P2-04), for every theme without its own. Styled with the theme tokens only.
    A card per certification with a badge mark: its name, the issuer, when it was issued and expires,
    and a link to check the credential. Without certifications the section is left out, except in
    the preview.
--}}
@php
    $locale = $site->locale->value;
@endphp

@if ($items !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />

            @if ($items === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_certifications', [], $locale) }}</p>
            @else
                <ul role="list" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($items as $certification)
                        <li class="flex flex-col gap-3 rounded-site border border-line bg-surface p-6">
                            <span aria-hidden="true" class="flex size-11 items-center justify-center rounded-site bg-primary/10 text-primary">
                                <x-ui.icon name="shield" class="size-6" />
                            </span>
                            <h3 dir="auto" class="font-heading text-lg font-semibold text-balance">{{ $certification->name }}</h3>
                            @if ($certification->issuer !== null)
                                <p dir="auto" class="font-medium text-muted">{{ $certification->issuer }}</p>
                            @endif
                            @include('sites.partials.certification-dates', ['certification' => $certification, 'locale' => $locale])
                            @include('sites.partials.profile-link', ['url' => $certification->credentialUrl, 'label' => __('site.profile.credential', [], $locale), 'name' => $certification->name, 'locale' => $locale])
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-sites.section>
@endif
