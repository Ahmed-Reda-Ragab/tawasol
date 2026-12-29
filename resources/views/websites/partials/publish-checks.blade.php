{{--
    The pre-publish checks (P1-09): blocking problems first, then warnings, each with its
    code in data-check. On the website page's publishing card and the wizard's publish step.
    $report (PublishReport).
--}}
<section id="publish-checks" class="flex flex-col gap-3" aria-labelledby="publish-checks-title">
    <h3 id="publish-checks-title" class="text-sm font-semibold text-stone-900">{{ __('publishing.checks.title') }}</h3>

    @if ($report->problems === [])
        <p class="flex items-center gap-2 text-sm text-emerald-700"><x-ui.icon name="check-circle" class="size-5 shrink-0" />{{ __('publishing.checks.all_good') }}</p>
    @endif

    @if ($report->blocking() !== [])
        <div class="flex flex-col gap-2">
            <p class="text-sm font-medium text-red-700">{{ __('publishing.checks.blocking') }}</p>
            <ul class="flex flex-col gap-2">
                @foreach ($report->blocking() as $problem)
                    <li class="flex items-start gap-2 text-sm text-stone-700" data-check="{{ $problem->code }}">
                        <x-ui.icon name="warning" class="mt-0.5 size-4 shrink-0 text-red-600" />
                        <span>{{ $problem->message }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($report->warnings() !== [])
        <div class="flex flex-col gap-2">
            <p class="text-sm font-medium text-amber-800">{{ __('publishing.checks.warnings') }}</p>
            <ul class="flex flex-col gap-2">
                @foreach ($report->warnings() as $problem)
                    <li class="flex items-start gap-2 text-sm text-stone-700" data-check="{{ $problem->code }}">
                        <x-ui.icon name="info" class="mt-0.5 size-4 shrink-0 text-amber-600" />
                        <span>{{ $problem->message }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
