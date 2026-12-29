{{--
    Shared · Team, grid (P2-19), for every theme without its own. Styled with the theme tokens only.
    One card per member from TeamSection::viewData: the photo (or the first letter of the name),
    the name (a link when the member has one), the role and the bio. The name sits beside the
    photo, so the photo has an empty alt. Without members, the section is left out except in the preview.
--}}
@php
    $locale = $site->locale->value;
    $columns = match (count($members)) {
        1 => 'mx-auto w-full max-w-xs',
        2 => 'mx-auto w-full max-w-2xl sm:grid-cols-2',
        4, 7, 8 => 'sm:grid-cols-2 lg:grid-cols-4',
        default => 'sm:grid-cols-2 lg:grid-cols-3',
    };
@endphp

@if ($members !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" align="center" />

            @if ($members === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_items', [], $locale) }}</p>
            @else
                <ul class="grid gap-6 {{ $columns }}">
                    @foreach ($members as $member)
                        <li class="flex flex-col overflow-hidden rounded-site border border-line bg-surface">
                            @if ($member['photo'] !== null)
                                <x-sites.image :uuid="$member['photo']" alt="" sizes="(min-width: 1024px) 280px, (min-width: 640px) 45vw, 100vw" class="aspect-square w-full object-cover" />
                            @else
                                <span aria-hidden="true" class="flex aspect-square w-full items-center justify-center bg-primary/10 font-heading text-6xl font-bold text-primary">{{ $member['initial'] }}</span>
                            @endif

                            <div class="flex flex-1 flex-col gap-2 p-5">
                                @include('sites.partials.member-name', ['member' => $member, 'locale' => $locale, 'class' => 'font-heading text-lg font-semibold'])
                                @if ($member['role'] !== '')
                                    <p class="text-sm font-semibold text-accent-ink" dir="auto">{{ $member['role'] }}</p>
                                @endif
                                @if ($member['bio'] !== '')
                                    <p class="leading-relaxed whitespace-pre-line text-muted" dir="auto">{{ $member['bio'] }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-sites.section>
@endif
