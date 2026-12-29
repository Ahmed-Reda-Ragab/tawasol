{{--
    The abuse report queue (P1-21): open reports by default, newest first. Each report
    links to its website, where staff can suspend it, and has its own status change.
    Visitor text gets dir="auto"; emails are isolated left to right.
--}}
<x-layouts::admin :title="__('nav.admin.abuse_reports')">
    <nav aria-label="{{ __('admin.abuse_reports.filter') }}" class="flex flex-wrap gap-2">
        @foreach ([...array_keys($statuses), \App\Modules\Platform\Http\Controllers\Admin\AbuseReportController::ALL] as $key)
            @php($isCurrent = $filter === $key)
            <a
                href="{{ route('admin.abuse-reports.index', ['status' => $key]) }}"
                @if ($isCurrent) aria-current="page" @endif
                @class([
                    'inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-medium focus-visible:outline-2 focus-visible:outline-brand-600',
                    'border-brand-600 bg-brand-50 text-brand-700' => $isCurrent,
                    'border-stone-300 bg-white text-stone-700 hover:bg-stone-50' => ! $isCurrent,
                ])
            >
                {{ $statuses[$key] ?? __('admin.abuse_reports.all') }}
                <span class="rounded-full bg-stone-100 px-1.5 text-xs text-stone-600">{{ $format->number($counts[$key] ?? 0) }}</span>
            </a>
        @endforeach
    </nav>

    @if ($reports->isEmpty())
        <x-ui.empty-state icon="shield" :title="__('admin.abuse_reports.empty')" />
    @else
        <ul class="flex flex-col gap-4">
            @foreach ($reports as $report)
                <li class="flex flex-col gap-3 rounded-xl border border-stone-200 bg-white p-5 shadow-xs">
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <x-ui.badge :color="$report->status->color()">{{ $report->status->label() }}</x-ui.badge>
                        <span class="font-semibold text-stone-900">{{ $report->reason->label() }}</span>
                        <span class="text-stone-500" dir="ltr">{{ $report->website_slug.'.'.config('sites.domain') }}</span>
                        <time class="ms-auto text-stone-500" datetime="{{ $report->created_at?->toIso8601String() }}" title="{{ $format->dateTime($report->created_at ?? now()) }}">{{ $format->relative($report->created_at ?? now()) }}</time>
                    </div>

                    @if (filled($report->details))
                        <p dir="auto" class="whitespace-pre-line text-sm text-stone-700">{{ $report->details }}</p>
                    @endif

                    <dl class="flex flex-wrap gap-x-6 gap-y-1 text-xs text-stone-500">
                        <div class="flex gap-1">
                            <dt>{{ __('admin.abuse_reports.reporter') }}</dt>
                            <dd dir="ltr">{{ $report->reporter_email ?? __('admin.abuse_reports.anonymous') }}</dd>
                        </div>
                        @if ($report->reviewer)
                            <div class="flex gap-1">
                                <dt>{{ __('admin.abuse_reports.reviewed_by') }}</dt>
                                <dd><bdi>{{ $report->reviewer->name }}</bdi></dd>
                            </div>
                        @endif
                    </dl>

                    <div class="flex flex-wrap items-end justify-between gap-3 border-t border-stone-100 pt-3">
                        <form method="POST" action="{{ route('admin.abuse-reports.update', $report) }}" class="flex items-end gap-2">
                            @csrf
                            @method('PATCH')
                            <div class="w-44">
                                <x-ui.select name="status" :id="'status-'.$report->id" :label="__('admin.abuse_reports.status')" :options="$statuses" :value="$report->status" />
                            </div>
                            <x-ui.button type="submit" variant="secondary">{{ __('admin.abuse_reports.save') }}</x-ui.button>
                        </form>

                        @if ($report->website_id !== null)
                            <x-ui.button :href="route('admin.websites.show', $report->website_id).'#suspension'" variant="ghost" icon="shield">{{ __('admin.abuse_reports.open_website') }}</x-ui.button>
                        @else
                            <span class="text-sm text-stone-500">{{ __('admin.abuse_reports.website_gone') }}</span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        {{ $reports->links() }}
    @endif
</x-layouts::admin>
