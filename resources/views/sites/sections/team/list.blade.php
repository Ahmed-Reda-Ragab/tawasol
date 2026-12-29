{{--
    Shared · Team, list (P2-19), for every theme without its own. Styled with the theme tokens only.
    One row per member from TeamSection::viewData: a round photo (or the first letter of the name)
    beside the name (a link when the member has one), the role and the bio; two columns on large
    screens. The name sits beside the photo, so the photo has an empty alt. Without members, the
    section is left out except in the preview.
--}}
@php
    $locale = $site->locale->value;
@endphp

@if ($members !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />

            @if ($members === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_items', [], $locale) }}</p>
            @else
                <ul class="grid gap-x-12 gap-y-8 lg:grid-cols-2">
                    @foreach ($members as $member)
                        <li class="flex items-start gap-5 border-b border-line pb-8">
                            @if ($member['photo'] !== null)
                                <x-sites.image :uuid="$member['photo']" alt="" sizes="96px" class="size-20 shrink-0 rounded-full object-cover sm:size-24" />
                            @else
                                <span aria-hidden="true" class="flex size-20 shrink-0 items-center justify-center rounded-full bg-primary font-heading text-2xl font-bold text-on-primary sm:size-24">{{ $member['initial'] }}</span>
                            @endif

                            <div class="flex min-w-0 flex-col gap-1.5">
                                @include('sites.partials.member-name', ['member' => $member, 'locale' => $locale, 'class' => 'font-heading text-xl font-semibold'])
                                @if ($member['role'] !== '')
                                    <p class="text-sm font-semibold text-accent-ink" dir="auto">{{ $member['role'] }}</p>
                                @endif
                                @if ($member['bio'] !== '')
                                    <p class="mt-1 leading-relaxed whitespace-pre-line text-muted" dir="auto">{{ $member['bio'] }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-sites.section>
@endif
