{{--
    The year and role of a profile project (P2-06), above its title: "2024 · Lead designer".
    The year is a <time> isolated with <bdi>; the role is the owner's words.

    $project (a ProjectCard).
--}}
@if ($project->year !== null || $project->role !== null)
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
    </p>
@endif
