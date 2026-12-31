{{--
    A project's story (S28), opened from its card: the client's field, the problem, the solution,
    the tools and the result. A <details>, so it opens from the keyboard and without JS. Nothing
    is printed for a project without a problem, a solution or a result.

    $project (a ProjectCard), $locale.
--}}
@if ($project->isCaseStudy())
    @php
        $parts = array_filter([
            'client_industry' => $project->clientIndustry,
            'problem' => $project->problem,
            'solution' => $project->solution,
            'result' => $project->result,
        ], static fn (?string $text): bool => $text !== null);
    @endphp
    <details class="group/story rounded-site border border-line">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-site px-4 py-3 font-semibold text-primary-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary [&::-webkit-details-marker]:hidden">
            <span>{{ __('site.projects.read', [], $locale) }}<span class="sr-only">: <span dir="auto">{{ $project->title }}</span></span></span>
            <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4 shrink-0 group-open/story:rotate-180 motion-safe:transition"><path d="m5 8 5 5 5-5" /></svg>
        </summary>
        <dl class="flex flex-col gap-4 border-t border-line p-4">
            @foreach ($parts as $part => $text)
                <div class="flex flex-col gap-1">
                    <dt class="text-sm font-semibold">{{ __('site.projects.'.$part, [], $locale) }}</dt>
                    <dd dir="auto" class="leading-relaxed break-words whitespace-pre-line text-muted">{{ $text }}</dd>
                </div>
            @endforeach
            @if ($project->tools !== [])
                <div class="flex flex-col gap-2">
                    <dt class="text-sm font-semibold">{{ __('site.projects.tools', [], $locale) }}</dt>
                    <dd>
                        <ul role="list" class="flex flex-wrap gap-2">
                            @foreach ($project->tools as $tool)
                                <li dir="auto" class="rounded-site border border-line bg-page px-3 py-1 text-sm text-ink">{{ $tool }}</li>
                            @endforeach
                        </ul>
                    </dd>
                </div>
            @endif
        </dl>
    </details>
@endif
