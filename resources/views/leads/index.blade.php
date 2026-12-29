{{--
    The leads inbox (P1-13): status chips with counts, a website filter, then one
    card per lead on phones and a table from md up. Visitor text gets dir="auto".
--}}
<x-layouts::app help="forms-leads" :title="__('crm.title')" :breadcrumbs="[['label' => __('crm.title')]]">
    <p class="max-w-2xl text-sm text-stone-600">{{ __('crm.intro') }}</p>

    @if ($totalCount === 0 && ! $isFiltered)
        <x-ui.empty-state icon="inbox" :title="__('crm.empty.title')" :description="__('crm.empty.body')" />
    @else
        <div class="flex flex-col gap-4">
            @if (count($websiteNames) > 1)
                <form method="GET" action="{{ route('leads.index') }}" class="flex items-end gap-2 sm:max-w-md">
                    @if ($status !== null)
                        <input type="hidden" name="status" value="{{ $status->value }}">
                    @endif

                    <div class="min-w-0 flex-1">
                        <x-ui.select
                            name="website"
                            :label="__('crm.filters.website')"
                            :options="['' => __('crm.filters.all_websites')] + $websiteNames"
                            :value="$websiteId"
                        />
                    </div>

                    <x-ui.button type="submit" variant="secondary">{{ __('crm.filters.apply') }}</x-ui.button>
                </form>
            @endif

            <nav aria-label="{{ __('crm.filters.statuses') }}" class="-mx-4 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
                <ul class="flex gap-2 whitespace-nowrap">
                    @foreach ([null, ...$statuses] as $chip)
                        @php
                            $isCurrent = $chip === $status;
                            $count = $chip === null ? $totalCount : ($statusCounts[$chip->value] ?? 0);
                        @endphp

                        <li>
                            <a
                                href="{{ route('leads.index', array_filter(['status' => $chip?->value, 'website' => $websiteId])) }}"
                                @if ($isCurrent) aria-current="page" @endif
                                @class([
                                    'inline-flex min-h-9 items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600',
                                    'border-brand-600 bg-brand-600 text-white' => $isCurrent,
                                    'border-stone-200 bg-white text-stone-700 hover:bg-stone-50' => ! $isCurrent,
                                ])
                            >
                                {{ $chip?->label() ?? __('crm.filters.all') }}
                                <span @class([
                                    'rounded-full px-1.5 text-xs',
                                    'bg-white/20 text-white' => $isCurrent,
                                    'bg-stone-100 text-stone-600' => ! $isCurrent,
                                ])>{{ $format->number($count) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </div>

        @if ($leads->isEmpty())
            <x-ui.empty-state icon="inbox" :title="__('crm.empty.filtered_title')" :description="__('crm.empty.filtered_body')">
                <x-ui.button :href="route('leads.index')" variant="secondary">{{ __('crm.empty.show_all') }}</x-ui.button>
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
                                <a href="{{ route('leads.show', $lead) }}" class="block truncate font-medium text-stone-900 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600" dir="auto">{{ $lead->contact->displayName() }}</a>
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
