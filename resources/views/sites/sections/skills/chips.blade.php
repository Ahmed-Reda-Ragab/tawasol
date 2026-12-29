{{--
    Shared · Skills, chips (P2-04), for every theme without its own. Styled with the theme tokens only.
    The owner's skills from the profile as rounded chips, under their group's name when they have one
    ($groups from SkillsSection). Levels are left to the bars layout. Without skills the section is
    left out, except in the preview.
--}}
@php
    $locale = $site->locale->value;
@endphp

@if ($items !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-5xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />

            @if ($items === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_skills', [], $locale) }}</p>
            @else
                <div class="flex flex-col gap-8">
                    @foreach ($groups as $group)
                        <div class="flex flex-col gap-3">
                            @if ($group['name'] !== null)
                                <h3 dir="auto" class="font-heading text-lg font-semibold">{{ $group['name'] }}</h3>
                            @endif
                            <ul role="list" class="flex flex-wrap gap-2.5">
                                @foreach ($group['skills'] as $skill)
                                    <li dir="auto" class="rounded-full border border-line bg-surface px-4 py-1.5 font-medium">{{ $skill->name }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </x-sites.section>
@endif
