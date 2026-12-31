{{--
    The leads inbox (P1-13, P3-01): search and filters (website, service, tag,
    dates) kept in the query string, status chips with counts (open leads by
    default, newest first), then one card per lead on phones and a table from md
    up. Visitor text gets dir="auto".
--}}
@php
    $chips = [
        \App\Modules\Crm\Services\LeadFilters::OPEN => ['label' => __('crm.filters.open'), 'count' => $openCount],
        \App\Modules\Crm\Services\LeadFilters::ALL => ['label' => __('crm.filters.all'), 'count' => $totalCount],
    ];

    foreach ($statuses as $chipStatus) {
        $chips[$chipStatus->value] = ['label' => $chipStatus->label(), 'count' => $statusCounts[$chipStatus->value] ?? 0];
    }
@endphp

<x-layouts::app help="forms-leads" :title="__('crm.title')" :breadcrumbs="[['label' => __('crm.title')]]">
    <x-slot:actions>
        @include('leads.partials.view-switch', ['current' => 'list'])
        <x-ui.button :href="route('leads.create')" icon="plus" data-lead="add">{{ __('crm.manual.add') }}</x-ui.button>
        <x-ui.button :href="route('tags.index')" variant="secondary" icon="tag">{{ __('crm.tags.manage') }}</x-ui.button>
    </x-slot:actions>

    @include('leads.partials.crm-nav')

    <p class="max-w-2xl text-sm text-stone-600">{{ __('crm.intro') }}</p>

    @if (! $hasLeads)
        <x-ui.empty-state icon="inbox" :title="__('crm.empty.title')" :description="__('crm.empty.body')">
            <x-ui.button :href="route('leads.create')" variant="secondary" icon="plus">{{ __('crm.manual.add') }}</x-ui.button>
        </x-ui.empty-state>
    @else
        <div class="flex flex-col gap-4">
            @include('leads.partials.filters', ['action' => route('leads.index'), 'keepStatus' => true])

            <nav aria-label="{{ __('crm.follow_up.lists') }}" class="flex flex-wrap items-center gap-2 text-sm" data-leads="follow-ups">
                <span class="font-medium text-stone-600">{{ __('crm.follow_up.lists') }}</span>
                @foreach ([\App\Modules\Crm\Services\LeadFilters::DUE_TODAY => 'today', \App\Modules\Crm\Services\LeadFilters::DUE_OVERDUE => 'overdue'] as $dueValue => $dueKey)
                    @php
                        $isDue = $filters->due === $dueValue;
                    @endphp
                    <a
                        href="{{ route('leads.index', $filters->query(['due' => $isDue ? null : $dueValue])) }}"
                        @if ($isDue) aria-current="page" @endif
                        @class([
                            'inline-flex min-h-9 items-center gap-2 rounded-full border px-3 py-1.5 font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600',
                            'border-brand-600 bg-brand-600 text-white' => $isDue,
                            'border-stone-200 bg-white text-stone-700 hover:bg-stone-50' => ! $isDue,
                        ])
                    >
                        <x-ui.icon :name="$dueKey === 'overdue' ? 'warning' : 'clock'" class="size-4" />
                        {{ __('crm.follow_up.'.$dueKey) }}
                        <span @class([
                            'rounded-full px-1.5 text-xs',
                            'bg-white/20 text-white' => $isDue,
                            'bg-red-100 text-red-800' => ! $isDue && $dueKey === 'overdue' && $followUpCounts[$dueKey] > 0,
                            'bg-stone-100 text-stone-600' => ! $isDue && ! ($dueKey === 'overdue' && $followUpCounts[$dueKey] > 0),
                        ])>{{ $format->number($followUpCounts[$dueKey]) }}</span>
                    </a>
                @endforeach
            </nav>

            <nav aria-label="{{ __('crm.filters.statuses') }}" class="-mx-4 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
                <ul class="flex gap-2 whitespace-nowrap">
                    @foreach ($chips as $chipValue => $chip)
                        @php
                            $isCurrent = $chipValue === $filters->statusValue();
                        @endphp

                        <li>
                            <a
                                href="{{ route('leads.index', $filters->query(['status' => $chipValue])) }}"
                                @if ($isCurrent) aria-current="page" @endif
                                @class([
                                    'inline-flex min-h-9 items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600',
                                    'border-brand-600 bg-brand-600 text-white' => $isCurrent,
                                    'border-stone-200 bg-white text-stone-700 hover:bg-stone-50' => ! $isCurrent,
                                ])
                            >
                                {{ $chip['label'] }}
                                <span @class([
                                    'rounded-full px-1.5 text-xs',
                                    'bg-white/20 text-white' => $isCurrent,
                                    'bg-stone-100 text-stone-600' => ! $isCurrent,
                                ])>{{ $format->number($chip['count']) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </div>

        @if ($leads->isEmpty())
            <x-ui.empty-state icon="inbox" :title="__('crm.empty.filtered_title')" :description="__('crm.empty.filtered_body')">
                <x-ui.button :href="route('leads.index', ['status' => \App\Modules\Crm\Services\LeadFilters::ALL])" variant="secondary">{{ __('crm.empty.show_all') }}</x-ui.button>
            </x-ui.empty-state>
        @else
            {{-- Phones: one card per lead, the whole card is the link. --}}
            <ul class="flex flex-col gap-3 md:hidden" aria-label="{{ __('crm.list.caption') }}" data-leads="cards">
                @foreach ($leads as $lead)
                    @php
                        $preview = $lead->messagePreview();
                        $websiteName = $lead->website_id !== null ? ($websiteNames[$lead->website_id] ?? __('crm.removed_website')) : null;
                    @endphp

                    <li>
                        <a
                            href="{{ route('leads.show', $lead) }}"
                            class="flex flex-col gap-2 rounded-xl border border-stone-200 bg-white p-4 shadow-xs hover:border-stone-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <span class="min-w-0 truncate font-medium text-stone-900" dir="auto">{{ $lead->contact->displayName() }}</span>
                                <x-ui.badge :color="$lead->status->color()" class="shrink-0">{{ $lead->status->label() }}</x-ui.badge>
                            </div>

                            @if ($preview !== null)
                                <p class="line-clamp-2 text-sm text-stone-600" dir="auto">{{ $preview }}</p>
                            @endif

                            @include('leads.partials.tag-badges', ['tags' => $lead->tagsWithContact()])
                            @include('leads.partials.priority-badge', ['lead' => $lead])
                            @include('leads.partials.follow-up-badge', ['lead' => $lead, 'format' => $format])

                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-stone-500">
                                @if ($lead->form_type !== null)
                                    <x-ui.badge :color="$lead->form_type->color()">{{ $lead->form_type->label() }}</x-ui.badge>
                                @endif
                                @if ($websiteName !== null)
                                    <span class="min-w-0 truncate" dir="auto">{{ $websiteName }}</span>
                                @endif
                                <time datetime="{{ $lead->created_at?->toIso8601String() }}" title="{{ $format->dateTime($lead->created_at ?? now()) }}">{{ $format->relative($lead->created_at ?? now()) }}</time>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>

            {{-- From md up: a table. --}}
            <div class="hidden md:block" data-leads="table">
                <x-ui.table :caption="__('crm.list.caption')">
                    <x-slot:head>
                        <x-ui.table.th>{{ __('crm.list.contact') }}</x-ui.table.th>
                        <x-ui.table.th>{{ __('crm.list.form') }}</x-ui.table.th>
                        <x-ui.table.th>{{ __('crm.list.message') }}</x-ui.table.th>
                        <x-ui.table.th>{{ __('crm.list.website') }}</x-ui.table.th>
                        <x-ui.table.th>{{ __('crm.list.received') }}</x-ui.table.th>
                        <x-ui.table.th>{{ __('crm.list.status') }}</x-ui.table.th>
                    </x-slot:head>

                    @foreach ($leads as $lead)
                        @php
                            $preview = $lead->messagePreview(90);
                            $websiteName = $lead->website_id !== null ? ($websiteNames[$lead->website_id] ?? __('crm.removed_website')) : null;
                        @endphp

                        <tr class="hover:bg-stone-50">
                            <x-ui.table.td class="max-w-48">
                                <div class="flex flex-col gap-1">
                                    <a href="{{ route('leads.show', $lead) }}" class="block truncate font-medium text-stone-900 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600" dir="auto">{{ $lead->contact->displayName() }}</a>
                                    @include('leads.partials.tag-badges', ['tags' => $lead->tagsWithContact()])
                                    @include('leads.partials.priority-badge', ['lead' => $lead])
                                    @include('leads.partials.follow-up-badge', ['lead' => $lead, 'format' => $format])
                                </div>
                            </x-ui.table.td>
                            <x-ui.table.td class="whitespace-nowrap">
                                @if ($lead->form_type !== null)
                                    <x-ui.badge :color="$lead->form_type->color()">{{ $lead->form_type->label() }}</x-ui.badge>
                                @endif
                            </x-ui.table.td>
                            <x-ui.table.td class="max-w-72">
                                @if ($preview !== null)
                                    <span class="line-clamp-1 text-stone-600" dir="auto">{{ $preview }}</span>
                                @else
                                    <span class="text-stone-400">—</span>
                                @endif
                            </x-ui.table.td>
                            <x-ui.table.td class="max-w-40">
                                <span class="block truncate" dir="auto">{{ $websiteName ?? '—' }}</span>
                            </x-ui.table.td>
                            <x-ui.table.td class="whitespace-nowrap text-stone-500">
                                <time datetime="{{ $lead->created_at?->toIso8601String() }}" title="{{ $format->dateTime($lead->created_at ?? now()) }}">{{ $format->relative($lead->created_at ?? now()) }}</time>
                            </x-ui.table.td>
                            <x-ui.table.td class="whitespace-nowrap">
                                <x-ui.badge :color="$lead->status->color()">{{ $lead->status->label() }}</x-ui.badge>
                            </x-ui.table.td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </div>

            {{ $leads->links() }}
        @endif
    @endif
</x-layouts::app>
