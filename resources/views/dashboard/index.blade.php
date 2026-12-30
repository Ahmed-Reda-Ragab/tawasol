{{--
    The owner's home (P3-12). Mobile first: one column, then two from lg.
    $checklist: key, done, url (DashboardController); $onboarding: the pending wizard or null;
    $newLeads: RecentLead DTOs; $followUps: FollowUpDue DTOs; $websites: website, visits, leads.
--}}
@php
    $format = \App\Support\Localization\LocalizedFormatter::current();
    $language = \App\Enums\Locale::current()->value;
    $stepsDone = count(array_filter($checklist, static fn (array $step): bool => $step['done']));
    $checklistDone = $stepsDone === count($checklist);
    $chartBars = [];

    foreach ($dailyVisits as $date => $counts) {
        $chartBars[] = [
            'label' => \Carbon\CarbonImmutable::parse($date)->locale($language)->isoFormat('ddd D'),
            'value' => $counts->visits,
            'detail' => __('dashboard.websites.day', ['visits' => $format->number($counts->visits)]),
        ];
    }
@endphp

<x-layouts::app help="getting-started" :title="__('nav.dashboard')">
    <div class="flex flex-col gap-1">
        <p class="text-lg font-semibold text-stone-900">{{ __('dashboard.greeting', ['name' => auth()->user()->name]) }}</p>
        <p class="text-sm text-stone-600">{{ __('dashboard.workspace', ['workspace' => $workspace->name]) }}</p>
    </div>

    @unless ($checklistDone && $onboarding === null)
        <section class="flex flex-col gap-4 rounded-xl border border-brand-200 bg-brand-50 p-5" aria-labelledby="getting-started-title">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-start gap-3">
                    <div class="rounded-full bg-white p-2 text-brand-700 shadow-xs">
                        <x-ui.icon name="sparkles" class="size-5" />
                    </div>
                    <div class="flex flex-col gap-1">
                        @if ($onboarding !== null && $onboarding->started)
                            <h2 id="getting-started-title" class="text-base font-semibold text-stone-900">{{ __('onboarding.dashboard.continue_title') }}</h2>
                            <p class="text-sm text-stone-600">{{ __('onboarding.dashboard.continue_description', ['number' => $onboarding->stepNumber, 'count' => $onboarding->stepCount, 'step' => $onboarding->stepLabel]) }}</p>
                        @elseif ($onboarding !== null)
                            <h2 id="getting-started-title" class="text-base font-semibold text-stone-900">{{ __('onboarding.dashboard.title') }}</h2>
                            <p class="text-sm text-stone-600">{{ __('onboarding.dashboard.description') }}</p>
                        @else
                            <h2 id="getting-started-title" class="text-base font-semibold text-stone-900">{{ __('dashboard.checklist.title') }}</h2>
                            <p class="text-sm text-stone-600">{{ __('dashboard.checklist.description') }}</p>
                        @endif
                    </div>
                </div>

                @if ($onboarding !== null)
                    <x-ui.button :href="route('onboarding.index')" icon="arrow-end" class="shrink-0">
                        {{ $onboarding->started ? __('onboarding.dashboard.continue') : __('onboarding.dashboard.start') }}
                    </x-ui.button>
                @endif
            </div>

            <div class="flex flex-col gap-2">
                <p id="checklist-progress" class="text-xs font-medium text-stone-600">{{ __('dashboard.checklist.progress', ['done' => $stepsDone, 'count' => count($checklist)]) }}</p>
                <div class="h-1.5 overflow-hidden rounded-full bg-white" aria-hidden="true">
                    <div class="h-full rounded-full bg-brand-600" style="width: {{ (int) round($stepsDone / max(1, count($checklist)) * 100) }}%"></div>
                </div>
            </div>

            <ul class="grid gap-2 sm:grid-cols-2" aria-describedby="checklist-progress">
                @foreach ($checklist as $step)
                    <li>
                        <a
                            href="{{ $step['url'] }}"
                            data-step="{{ $step['key'] }}"
                            data-done="{{ $step['done'] ? 'true' : 'false' }}"
                            @class([
                                'flex h-full items-start gap-3 rounded-lg border bg-white px-4 py-3 text-sm focus-visible:outline-2 focus-visible:outline-brand-600',
                                'border-stone-200 hover:border-brand-300' => ! $step['done'],
                                'border-emerald-200' => $step['done'],
                            ])
                        >
                            @if ($step['done'])
                                <x-ui.icon name="check-circle" class="mt-0.5 size-5 shrink-0 text-emerald-600" />
                            @else
                                <span class="mt-0.5 size-5 shrink-0 rounded-full border-2 border-stone-300" aria-hidden="true"></span>
                            @endif
                            <span class="flex flex-col gap-0.5">
                                <span @class(['font-medium', 'text-stone-900' => ! $step['done'], 'text-stone-500 line-through decoration-stone-300' => $step['done']])>
                                    {{ __('dashboard.checklist.steps.'.$step['key'].'.title') }}
                                    <span class="sr-only">({{ $step['done'] ? __('dashboard.checklist.done') : __('dashboard.checklist.to_do') }})</span>
                                </span>
                                @unless ($step['done'])
                                    <span class="text-stone-600">{{ __('dashboard.checklist.steps.'.$step['key'].'.hint') }}</span>
                                @endunless
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endunless

    <section aria-labelledby="week-title">
        <h2 id="week-title" class="sr-only">{{ __('dashboard.stats.title') }}</h2>
        <dl class="grid grid-cols-3 gap-3">
            <div class="relative flex flex-col gap-1 rounded-xl border border-stone-200 bg-white p-4 shadow-xs hover:border-brand-300">
                <dt class="text-xs text-stone-500 sm:text-sm">
                    <a href="{{ route('leads.index', ['status' => 'new']) }}" class="after:absolute after:inset-0 focus-visible:outline-2 focus-visible:outline-brand-600">{{ __('dashboard.stats.new_leads') }}</a>
                </dt>
                <dd class="text-2xl font-semibold text-stone-900 tabular-nums">{{ $format->number($newLeadsCount) }}</dd>
            </div>
            <div class="flex flex-col gap-1 rounded-xl border border-stone-200 bg-white p-4 shadow-xs">
                <dt class="text-xs text-stone-500 sm:text-sm">{{ __('dashboard.stats.visits') }}</dt>
                <dd class="text-2xl font-semibold text-stone-900 tabular-nums">{{ $format->number($weekVisits->visits) }}</dd>
            </div>
            <div class="flex flex-col gap-1 rounded-xl border border-stone-200 bg-white p-4 shadow-xs">
                <dt class="text-xs text-stone-500 sm:text-sm">{{ __('dashboard.stats.leads') }}</dt>
                <dd class="text-2xl font-semibold text-stone-900 tabular-nums">{{ $format->number($weekLeads) }}</dd>
            </div>
        </dl>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card :title="__('dashboard.new_leads.title')">
            <x-slot:actions>
                <a href="{{ route('leads.index') }}" class="text-sm font-medium text-brand-700 hover:underline">{{ __('dashboard.new_leads.all') }}</a>
            </x-slot:actions>

            @if ($newLeads === [])
                <div class="flex items-start gap-3 text-sm text-stone-600">
                    <x-ui.icon name="inbox" class="size-5 shrink-0 text-stone-400" />
                    <p>{{ __('dashboard.new_leads.empty') }}</p>
                </div>
            @else
                <ul class="-my-3 divide-y divide-stone-100">
                    @foreach ($newLeads as $lead)
                        <li>
                            <a href="{{ route('leads.show', $lead->id) }}" class="flex items-center justify-between gap-3 py-3 hover:bg-stone-50 focus-visible:outline-2 focus-visible:outline-brand-600">
                                <span class="flex min-w-0 flex-col gap-0.5">
                                    <span class="truncate font-medium text-stone-900" dir="auto">{{ $lead->contactName }}</span>
                                    <span class="truncate text-sm text-stone-500">
                                        {{ $lead->formType !== null ? __('crm.form_types.'.$lead->formType) : __('dashboard.new_leads.no_form') }}
                                        @if ($lead->websiteId !== null)
                                            · <span dir="auto">{{ $websiteNames[$lead->websiteId] ?? __('crm.removed_website') }}</span>
                                        @endif
                                    </span>
                                </span>
                                <span class="shrink-0 text-xs text-stone-500">{{ $format->relative($lead->createdAt) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        {{-- Follow-ups due: P3-05 fills Crm\Contracts\FollowUps. Appointment requests (P3-15) add their card next to this one. --}}
        <x-ui.card :title="__('dashboard.follow_ups.title')">
            @if ($followUps === [])
                <div class="flex items-start gap-3 text-sm text-stone-600">
                    <x-ui.icon name="clock" class="size-5 shrink-0 text-stone-400" />
                    <p>{{ __('dashboard.follow_ups.empty') }}</p>
                </div>
            @else
                <p class="mb-2 text-sm text-stone-600">{{ __('dashboard.follow_ups.count', ['count' => $format->number($followUpsCount)]) }}</p>
                <ul class="-mb-3 divide-y divide-stone-100">
                    @foreach ($followUps as $followUp)
                        <li>
                            <a href="{{ route('leads.show', $followUp->leadId) }}" class="flex items-center justify-between gap-3 py-3 hover:bg-stone-50 focus-visible:outline-2 focus-visible:outline-brand-600">
                                <span class="truncate font-medium text-stone-900" dir="auto">{{ $followUp->contactName }}</span>
                                <span @class(['shrink-0 text-xs', 'text-red-700' => $followUp->overdue, 'text-stone-500' => ! $followUp->overdue])>
                                    {{ $followUp->overdue ? __('dashboard.follow_ups.overdue', ['time' => $format->relative($followUp->dueAt)]) : __('dashboard.follow_ups.today') }}
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>

    @if ($websites !== [])
        <aside class="flex flex-col gap-3 rounded-xl border border-stone-200 bg-white p-5 shadow-xs sm:flex-row sm:items-center sm:justify-between" aria-labelledby="invite-title">
            <div class="flex items-start gap-3">
                <x-ui.icon name="users" class="mt-0.5 size-5 shrink-0 text-brand-700" />
                <div class="flex flex-col gap-0.5 text-sm">
                    <h2 id="invite-title" class="font-semibold text-stone-900">{{ __('invites.title') }}</h2>
                    <p class="text-stone-600">{{ __('invites.dashboard.body', ['days' => $format->number((int) config('invitations.reward_days', 14))]) }}</p>
                </div>
            </div>
            <x-ui.button :href="route('invites.index')" variant="secondary" class="shrink-0">{{ __('invites.dashboard.action') }}</x-ui.button>
        </aside>
    @endif

    <x-ui.card :title="__('dashboard.websites.title')" :description="__('dashboard.websites.description')">
        @if ($websites === [])
            <div class="flex flex-col items-start gap-3 text-sm text-stone-600">
                <p>{{ __('dashboard.websites.empty') }}</p>
                <x-ui.button :href="$onboarding !== null ? route('onboarding.index') : route('websites.create')" icon="plus" variant="secondary">{{ __('dashboard.websites.create') }}</x-ui.button>
            </div>
        @else
            <div class="flex flex-col gap-5">
                <x-ui.bar-chart
                    :bars="$chartBars"
                    :label="__('dashboard.websites.chart')"
                    :summary="__('dashboard.websites.chart_summary', ['visits' => $format->number($weekVisits->visits), 'visitors' => $format->number($weekVisits->uniqueVisitors)])"
                />

                <ul class="-mb-3 divide-y divide-stone-100">
                    @foreach ($websites as $row)
                        <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-3">
                            <span class="flex min-w-0 items-center gap-2">
                                <a href="{{ route('websites.show', $row['website']->id) }}#insights" class="truncate font-medium text-stone-900 hover:underline" dir="auto">{{ $row['website']->name }}</a>
                                <x-ui.badge :color="$row['website']->statusColor">{{ $row['website']->statusLabel }}</x-ui.badge>
                            </span>
                            <span class="text-sm text-stone-600 tabular-nums">
                                {{ __('insights.week.summary', ['visits' => $format->number($row['visits']), 'leads' => $format->number($row['leads'])]) }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-ui.card>
</x-layouts::app>
