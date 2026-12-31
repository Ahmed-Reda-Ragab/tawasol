{{--
    The year and role of a profile project (P2-06), above its title: "2024 · Lead designer".
    The year is a <time> isolated with <bdi>; the role is the owner's words.

    A featured project says so first, and its category follows the role (S28).

    $project (a ProjectCard), $locale.
--}}
@if ($project->isFeatured)
    <p class="self-start rounded-site bg-primary px-3 py-1 text-xs font-semibold text-on-primary">{{ __('site.projects.featured', [], $locale) }}</p>
@endif
@if ($project->year !== null || $project->role !== null || $project->category !== null)
    <p class="flex flex-wrap items-center gap-x-2 text-xs font-semibold tracking-wide text-accent-ink uppercase">
        @if ($project->year !== null)
            <time datetime="{{ $project->year }}"><bdi>{{ $project->year }}</bdi></time>
        @endif
        @if ($project->year !== null && $project->role !== null)
            <span aria-hidden="true">·</span>
        @endif
        @if ($project->role !== null)
            <span dir="auto">{{ $project->role }}</span>
        @endif
        @if (($project->year !== null || $project->role !== null) && $project->category !== null)
            <span aria-hidden="true">·</span>
        @endif
        @if ($project->category !== null)
            <span dir="auto">{{ $project->category }}</span>
        @endif
    </p>
@endif
