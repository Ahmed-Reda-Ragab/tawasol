{{--
    Shared · Skills, bars (P2-04), for every theme without its own. Styled with the theme tokens only.
    Each skill with its level as five steps, filled up to the level; the steps are one image named
    "Level 4 of 5" for screen readers. A skill without a level shows only its name. Skills sit under
    their group's name when they have one ($groups from SkillsSection). Without skills the section
    is left out, except in the preview.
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
                <div class="flex flex-col gap-10">
                    @foreach ($groups as $group)
                        <div class="flex flex-col gap-4">
                            @if ($group['name'] !== null)
                                <h3 dir="auto" class="font-heading text-lg font-semibold">{{ $group['name'] }}</h3>
                            @endif
                            <ul role="list" class="grid gap-x-10 gap-y-5 sm:grid-cols-2">
                                @foreach ($group['skills'] as $skill)
                                    <li class="flex flex-col gap-2">
                                        <div class="flex items-baseline justify-between gap-4">
                                            <span dir="auto" class="font-medium">{{ $skill->name }}</span>
                                            @if ($skill->level !== null)
                                                <span aria-hidden="true" class="text-sm text-muted"><bdi>{{ $skill->level }}/{{ $skill->maxLevel }}</bdi></span>
                                            @endif
                                        </div>
                                        @if ($skill->level !== null)
                                            <div role="img" aria-label="{{ __('site.profile.level', ['level' => $skill->level, 'max' => $skill->maxLevel], $locale) }}" class="flex gap-1">
                                                @for ($step = 1; $step <= $skill->maxLevel; $step++)
                                                    <span @class(['h-2 flex-1 rounded-full', 'bg-primary' => $step <= $skill->level, 'bg-line' => $step > $skill->level])></span>
                                                @endfor
                                            </div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </x-sites.section>
@endif
