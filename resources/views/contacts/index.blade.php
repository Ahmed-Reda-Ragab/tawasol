{{--
    The contacts list (P3-03): a search by name, email or phone, then one card per
    contact on phones and a table from md up, most recently active first. Contact
    details are what visitors typed: dir="auto", phone numbers and emails isolated
    left to right.
--}}
<x-layouts::app help="crm" :title="__('crm.contacts.title')" :breadcrumbs="[['label' => __('crm.title'), 'url' => route('leads.index')], ['label' => __('crm.contacts.title')]]">
    @include('leads.partials.crm-nav')

    <p class="max-w-2xl text-sm text-stone-600">{{ __('crm.contacts.intro') }}</p>

    @if (! $hasContacts)
        <x-ui.empty-state icon="users" :title="__('crm.contacts.empty_title')" :description="__('crm.contacts.empty_body')" />
    @else
        @include('contacts.partials.search', ['action' => route('contacts.index'), 'search' => $search, 'id' => 'contacts-search'])

        @if ($contacts->isEmpty())
            <x-ui.empty-state icon="search" :title="__('crm.contacts.no_match_title')" :description="__('crm.contacts.no_match_body')">
                <x-ui.button :href="route('contacts.index')" variant="secondary">{{ __('crm.contacts.show_all') }}</x-ui.button>
            </x-ui.empty-state>
        @else
            <ul class="flex flex-col gap-3 md:hidden" aria-label="{{ __('crm.contacts.title') }}" data-contacts="cards">
                @foreach ($contacts as $contact)
                    <li>
                        <a
                            href="{{ route('contacts.show', $contact) }}"
                            class="flex flex-col gap-2 rounded-xl border border-stone-200 bg-white p-4 shadow-xs hover:border-stone-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <span class="min-w-0 truncate font-medium text-stone-900" dir="auto">{{ $contact->displayName() }}</span>
                                <x-ui.badge :color="$contact->lifecycle_stage === \App\Modules\Crm\Enums\ContactLifecycleStage::Customer ? 'green' : 'stone'" class="shrink-0">{{ $contact->lifecycle_stage->label() }}</x-ui.badge>
                            </div>
                            <div class="flex flex-col gap-0.5 text-sm text-stone-600">
                                @if ($contact->email !== null)
                                    <bdi dir="ltr" class="truncate">{{ $contact->email }}</bdi>
                                @endif
                                @if ($contact->phone !== null || $contact->phone_e164 !== null)
                                    <bdi dir="ltr">{{ $contact->phone ?? $contact->phone_e164 }}</bdi>
                                @endif
                            </div>
                            @include('leads.partials.tag-badges', ['tags' => $contact->tags])
                            <p class="text-xs text-stone-500">{{ trans_choice('crm.contacts.lead_count', $contact->leads_count, ['count' => $format->number($contact->leads_count)]) }}</p>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="hidden md:block" data-contacts="table">
                <x-ui.table :caption="__('crm.contacts.title')">
                    <x-slot:head>
                        <x-ui.table.th>{{ __('crm.contacts.columns.name') }}</x-ui.table.th>
                        <x-ui.table.th>{{ __('crm.contacts.columns.email') }}</x-ui.table.th>
                        <x-ui.table.th>{{ __('crm.contacts.columns.phone') }}</x-ui.table.th>
                        <x-ui.table.th>{{ __('crm.contacts.columns.company') }}</x-ui.table.th>
                        <x-ui.table.th>{{ __('crm.contacts.columns.leads') }}</x-ui.table.th>
                        <x-ui.table.th>{{ __('crm.contacts.columns.last_activity') }}</x-ui.table.th>
                    </x-slot:head>

                    @foreach ($contacts as $contact)
                        <tr class="hover:bg-stone-50">
                            <x-ui.table.td class="max-w-56">
                                <div class="flex flex-col gap-1">
                                    <a href="{{ route('contacts.show', $contact) }}" class="block truncate font-medium text-stone-900 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600" dir="auto">{{ $contact->displayName() }}</a>
                                    @include('leads.partials.tag-badges', ['tags' => $contact->tags])
                                </div>
                            </x-ui.table.td>
                            <x-ui.table.td class="max-w-56"><bdi dir="ltr" class="block truncate">{{ $contact->email ?? '—' }}</bdi></x-ui.table.td>
                            <x-ui.table.td class="whitespace-nowrap"><bdi dir="ltr">{{ $contact->phone ?? $contact->phone_e164 ?? '—' }}</bdi></x-ui.table.td>
                            <x-ui.table.td class="max-w-40"><span class="block truncate" dir="auto">{{ $contact->company ?? '—' }}</span></x-ui.table.td>
                            <x-ui.table.td class="whitespace-nowrap">{{ $format->number($contact->leads_count) }}</x-ui.table.td>
                            <x-ui.table.td class="whitespace-nowrap text-stone-500">
                                @php
                                    $lastActive = $contact->last_activity_at ?? $contact->first_seen_at;
                                @endphp
                                <time datetime="{{ $lastActive->toIso8601String() }}" title="{{ $format->dateTime($lastActive) }}">{{ $format->relative($lastActive) }}</time>
                            </x-ui.table.td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </div>

            {{ $contacts->links() }}
        @endif
    @endif
</x-layouts::app>
