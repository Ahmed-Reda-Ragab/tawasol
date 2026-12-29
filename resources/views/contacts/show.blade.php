{{--
    A contact's page (P3-03): edit and merge, quick actions, every lead they sent
    with its follow-up, notes on the contact (P3-04) and one timeline of everything
    about them and their leads (submissions, status changes, notes, follow-ups,
    merges), then their details and tags (P3-07). Contact details are what visitors
    typed: dir="auto", phone numbers and emails isolated left to right.
--}}
@php
    $name = $contact->displayName();
    $quickActions = array_filter([
        'call' => ['href' => $links['call'], 'icon' => 'phone-call', 'label' => __('crm.show.call')],
        'whatsapp' => ['href' => $links['whatsapp'], 'icon' => 'chat', 'label' => __('crm.show.whatsapp')],
        'email' => ['href' => $links['email'], 'icon' => 'envelope', 'label' => __('crm.show.email')],
    ], static fn (array $action): bool => $action['href'] !== null);
@endphp

<x-layouts::app help="crm"
    :title="$name"
    :breadcrumbs="[['label' => __('crm.contacts.title'), 'url' => route('contacts.index')], ['label' => $name]]"
>
    <x-slot:actions>
        <x-ui.button :href="route('contacts.edit', $contact)" variant="secondary" icon="pencil-square" data-contact="edit-link">{{ __('crm.contacts.edit.action') }}</x-ui.button>
        <x-ui.button :href="route('contacts.merge.create', $contact)" variant="secondary" icon="users" data-contact="merge-link">{{ __('crm.merge.action') }}</x-ui.button>
    </x-slot:actions>

    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center gap-2 text-sm text-stone-600">
            <x-ui.badge :color="$contact->lifecycle_stage === \App\Modules\Crm\Enums\ContactLifecycleStage::Customer ? 'green' : 'stone'">{{ $contact->lifecycle_stage->label() }}</x-ui.badge>
            <time datetime="{{ $contact->first_seen_at->toIso8601String() }}" title="{{ $format->dateTime($contact->first_seen_at) }}">
                {{ __('crm.contacts.first_seen', ['time' => $format->relative($contact->first_seen_at)]) }}
            </time>
        </div>

        @if ($quickActions !== [])
            <div role="group" aria-label="{{ __('crm.show.actions') }}" class="grid grid-cols-3 gap-2 sm:flex sm:flex-wrap">
                @foreach ($quickActions as $action => $link)
                    <a
                        href="{{ $link['href'] }}"
                        data-action="{{ $action }}"
                        @if ($action === 'whatsapp') target="_blank" rel="noopener noreferrer" @endif
                        @class([
                            'inline-flex min-h-11 flex-col items-center justify-center gap-1 rounded-xl border bg-white px-3 py-2 text-sm font-medium shadow-xs focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:flex-row sm:gap-2 sm:px-4',
                            'border-emerald-300 text-emerald-800 hover:bg-emerald-50' => $action === 'whatsapp',
                            'border-stone-300 text-stone-700 hover:bg-stone-50' => $action !== 'whatsapp',
                        ])
                    >
                        <x-ui.icon :name="$link['icon']" class="size-5" />
                        {{ $link['label'] }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-3 lg:items-start">
        <div class="flex flex-col gap-6 lg:col-span-2">
            <x-ui.card :title="__('crm.contacts.leads')">
                <ul class="flex flex-col divide-y divide-stone-100" data-contact="leads">
                    @foreach ($contact->leads as $lead)
                        @php($websiteName = $lead->website_id !== null ? ($websiteNames[$lead->website_id] ?? __('crm.removed_website')) : null)
                        <li class="flex flex-wrap items-center gap-x-3 gap-y-1 py-3 first:pt-0 last:pb-0">
                            <a href="{{ route('leads.show', $lead) }}" class="font-medium text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600">
                                {{ $lead->form_type?->label() ?? __('crm.contacts.lead') }}
                            </a>
                            <x-ui.badge :color="$lead->status->color()">{{ $lead->status->label() }}</x-ui.badge>
                            @if ($websiteName !== null)
                                <span class="min-w-0 truncate text-sm text-stone-500" dir="auto">{{ $websiteName }}</span>
                            @endif
                            <time class="text-sm text-stone-500" datetime="{{ $lead->created_at?->toIso8601String() }}" title="{{ $format->dateTime($lead->created_at ?? now()) }}">{{ $format->relative($lead->created_at ?? now()) }}</time>
                            <div class="basis-full">@include('leads.partials.follow-up-badge', ['lead' => $lead, 'format' => $format])</div>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>

            <x-ui.card :title="__('crm.contacts.timeline')">
                <div class="flex flex-col gap-6">
                    @include('leads.partials.note-form', ['action' => route('contacts.notes.store', $contact)])

                    @include('leads.partials.timeline', ['activities' => $contact->activities, 'formType' => null, 'format' => $format, 'showLead' => true])
                </div>
            </x-ui.card>
        </div>

        <div class="flex flex-col gap-6">
            <x-ui.card :title="__('crm.show.contact')">
                <dl class="flex flex-col gap-3 text-sm" data-contact="details">
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-stone-500">{{ __('crm.show.name') }}</dt>
                        <dd class="break-words text-stone-900" dir="auto">{{ $contact->name ?? __('crm.show.not_given') }}</dd>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-stone-500">{{ __('crm.show.email_address') }}</dt>
                        <dd class="break-all text-stone-900"><bdi dir="ltr">{{ $contact->email ?? __('crm.show.not_given') }}</bdi></dd>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-stone-500">{{ __('crm.show.phone') }}</dt>
                        <dd class="text-stone-900"><bdi dir="ltr">{{ $contact->phone ?? $contact->phone_e164 ?? __('crm.show.not_given') }}</bdi></dd>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-stone-500">{{ __('crm.contacts.edit.company') }}</dt>
                        <dd class="break-words text-stone-900" dir="auto">{{ $contact->company ?? __('crm.show.not_given') }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card :title="__('crm.tags.title')">
                @include('leads.partials.tag-picker', [
                    'action' => route('contacts.tags.update', $contact),
                    'selected' => $contact->tags,
                    'tags' => $tags,
                    'idPrefix' => 'contact',
                ])
            </x-ui.card>
        </div>
    </div>
</x-layouts::app>
