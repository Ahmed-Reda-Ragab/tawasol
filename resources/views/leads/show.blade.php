{{--
    One lead (P1-13): badges, quick actions (call, WhatsApp, email) and the status
    change first (Won asks for the value, Lost for the reason: P3-02), then the
    form answers with the labels the visitor saw, the notes and timeline (P3-04),
    the follow-up (P3-05), the tags (P3-07), the contact (with its appointment, P3-16)
    and the source. Visitor text gets dir="auto"; phone numbers and emails are
    isolated left to right.
--}}
@php
    $name = $contact->displayName();
    $quickActions = array_filter([
        'call' => ['href' => $links['call'], 'icon' => 'phone-call', 'label' => __('crm.show.call')],
        'whatsapp' => ['href' => $links['whatsapp'], 'icon' => 'chat', 'label' => __('crm.show.whatsapp')],
        'email' => ['href' => $links['email'], 'icon' => 'envelope', 'label' => __('crm.show.email')],
    ], static fn (array $action): bool => $action['href'] !== null);
@endphp

<x-layouts::app help="forms-leads"
    :title="$name"
    :breadcrumbs="[['label' => __('crm.title'), 'url' => route('leads.index')], ['label' => $name]]"
>
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center gap-2 text-sm text-stone-600">
            @if ($lead->form_type !== null)
                <x-ui.badge :color="$lead->form_type->color()">{{ $lead->form_type->label() }}</x-ui.badge>
            @endif
            <x-ui.badge :color="$lead->status->color()">{{ $lead->status->label() }}</x-ui.badge>
            <time datetime="{{ $lead->created_at?->toIso8601String() }}" title="{{ $format->dateTime($lead->created_at ?? now()) }}">
                {{ __('crm.show.received', ['time' => $format->relative($lead->created_at ?? now())]) }}
            </time>
            @include('leads.partials.priority-badge', ['lead' => $lead])
            @if ($lead->formattedValue($format) !== null)
                <span class="font-medium text-emerald-700" data-lead="value">{{ __('crm.show.value', ['value' => $lead->formattedValue($format)]) }}</span>
            @endif
        </div>

        @if ($lead->lostReasonText() !== null)
            <p class="text-sm text-stone-600" data-lead="lost-reason">{{ __('crm.show.lost_reason') }} <span dir="auto">{{ $lead->lostReasonText() }}</span></p>
        @endif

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

        <form
            method="POST"
            action="{{ route('leads.update', $lead) }}"
            class="flex flex-col gap-3 sm:max-w-md"
            x-data="{ status: @js((string) old('status', $lead->status->value)) }"
            data-lead="status-form"
        >
            @csrf
            @method('PATCH')

            <div class="flex items-end gap-2">
                <div class="min-w-0 flex-1">
                    <x-ui.select
                        name="status"
                        :label="__('crm.show.status_field')"
                        :options="collect($statuses)->mapWithKeys(static fn ($status): array => [$status->value => $status->label()])->all()"
                        :value="$lead->status"
                        x-model="status"
                    />
                </div>

                <x-ui.button type="submit">{{ __('crm.show.save_status') }}</x-ui.button>
            </div>

            <div x-show="status === @js(\App\Modules\Crm\Enums\LeadStatus::Won->value)" x-cloak>
                <x-ui.input
                    name="value"
                    :label="__('crm.outcome.value_in', ['currency' => $currency])"
                    :hint="__('crm.outcome.value_hint')"
                    inputmode="decimal"
                    autocomplete="off"
                    dir="ltr"
                />
            </div>

            <div x-show="status === @js(\App\Modules\Crm\Enums\LeadStatus::Lost->value)" x-cloak class="flex flex-col gap-3">
                <x-ui.select
                    name="lost_reason_code"
                    :label="__('crm.outcome.reason')"
                    :options="['' => __('crm.outcome.no_reason')] + \App\Modules\Crm\Enums\LostReason::options()"
                />
                <x-ui.textarea
                    name="lost_reason"
                    :label="__('crm.outcome.reason_details')"
                    :hint="__('crm.outcome.reason_hint')"
                    rows="2"
                    maxlength="{{ \App\Modules\Crm\Http\Requests\UpdateLeadRequest::LOST_REASON_MAX_LENGTH }}"
                    dir="auto"
                />
            </div>
        </form>
    </div>

    <div class="grid gap-6 lg:grid-cols-3 lg:grid-rows-[auto_1fr] lg:items-start">
        <x-ui.card :title="__('crm.show.answers')" :description="__('crm.show.answers_intro')" class="lg:col-span-2">
            @if ($answers === [])
                <p class="text-sm text-stone-500">{{ __('crm.show.no_answers') }}</p>
            @else
                @if ($filesIssue !== null)
                    <div class="mb-4 flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" data-lead="files-issue">
                        <x-ui.icon name="warning" class="size-5 shrink-0" />
                        <p>
                            {{ $filesIssue->message() }}
                            @if ($filesIssue === \App\Modules\Crm\Enums\FilesIssue::StorageFull)
                                <a href="{{ route('billing.index') }}" class="font-medium underline">{{ __('billing.upgrade.action') }}</a>
                            @endif
                        </p>
                    </div>
                @endif
                <dl class="divide-y divide-stone-100" data-lead="answers">
                    @foreach ($answers as $answer)
                        <div class="flex flex-col gap-1 py-3 first:pt-0 last:pb-0 sm:grid sm:grid-cols-3 sm:gap-4">
                            <dt class="text-sm font-medium text-stone-500" dir="auto">{{ $answer['label'] }}</dt>
                            <dd class="min-w-0 text-sm break-words text-stone-900 sm:col-span-2">
                                @if ($answer['files'] !== [])
                                    <ul class="flex flex-col gap-1.5" data-lead="files">
                                        @foreach ($answer['files'] as $file)
                                            <li>
                                                <a href="{{ $file['url'] }}" class="inline-flex max-w-full items-center gap-2 font-medium text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600">
                                                    <x-ui.icon name="arrow-down-tray" class="size-4 shrink-0" />
                                                    <span class="min-w-0 break-all" dir="auto">{{ $file['name'] }}</span>
                                                    <bdi dir="ltr" class="shrink-0 font-normal text-stone-500">{{ $file['size'] }}</bdi>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                    @if ($filesIssue !== null)
                                        <p class="mt-2 text-stone-600">{{ __('crm.files.sent') }} <span dir="auto">{{ $answer['text'] }}</span></p>
                                    @endif
                                @elseif ($answer['text'] === null)
                                    <span class="text-stone-400">{{ __('crm.show.not_given') }}</span>
                                @elseif ($answer['ltr'])
                                    <bdi dir="ltr">{{ $answer['text'] }}</bdi>
                                @else
                                    <span dir="auto" @class(['whitespace-pre-line' => $answer['long']])>{{ $answer['text'] }}</span>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </x-ui.card>

        <div class="flex flex-col gap-6 lg:col-start-3 lg:row-span-2 lg:row-start-1">
            @if ($lead->appointment !== null)
                @include('appointments.partials.lead-card', ['appointment' => $lead->appointment])
            @endif

            @if ($package !== null)
                <x-ui.card :title="__('crm.package.title')">
                    @include('leads.partials.package')
                </x-ui.card>
            @endif

            @includeWhen($lead->status === \App\Modules\Crm\Enums\LeadStatus::Won, 'leads.partials.review')

            <x-ui.card :title="__('crm.follow_up.title')">
                @include('leads.partials.follow-up', ['lead' => $lead, 'format' => $format, 'timezone' => $timezone])
            </x-ui.card>

            <x-ui.card :title="__('crm.details.title')">
                @include('leads.partials.details', ['lead' => $lead])
            </x-ui.card>

            <x-ui.card :title="__('crm.tags.title')">
                @include('leads.partials.tag-picker', [
                    'action' => route('leads.tags.update', $lead),
                    'selected' => $lead->tags,
                    'tags' => $tags,
                    'idPrefix' => 'lead',
                ])
            </x-ui.card>

            <x-ui.card :title="__('crm.show.contact')">
                <dl class="flex flex-col gap-3 text-sm">
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-stone-500">{{ __('crm.show.name') }}</dt>
                        <dd class="break-words text-stone-900" dir="auto">{{ $contact->name ?? __('crm.show.not_given') }}</dd>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-stone-500">{{ __('crm.show.email_address') }}</dt>
                        <dd class="break-all text-stone-900">
                            @if ($links['email'] !== null)
                                <a href="{{ $links['email'] }}" class="text-brand-700 hover:underline"><bdi dir="ltr">{{ $contact->email }}</bdi></a>
                            @else
                                <bdi dir="ltr">{{ $contact->email ?? __('crm.show.not_given') }}</bdi>
                            @endif
                        </dd>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-stone-500">{{ __('crm.show.phone') }}</dt>
                        <dd class="text-stone-900">
                            @if ($links['call'] !== null)
                                <a href="{{ $links['call'] }}" class="text-brand-700 hover:underline"><bdi dir="ltr">{{ $contact->phone ?? $contact->phone_e164 }}</bdi></a>
                            @else
                                <bdi dir="ltr">{{ $contact->phone ?? __('crm.show.not_given') }}</bdi>
                            @endif
                        </dd>
                    </div>
                    @if ($contact->tags->isNotEmpty())
                        <div class="flex flex-col gap-1">
                            <dt class="text-stone-500">{{ __('crm.show.contact_tags') }}</dt>
                            <dd>@include('leads.partials.tag-badges', ['tags' => $contact->tags])</dd>
                        </div>
                    @endif
                </dl>

                @if (! $contact->trashed())
                    <a href="{{ route('contacts.show', $contact) }}" class="mt-4 inline-flex items-center gap-1 text-sm font-medium text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600" data-lead="contact-link">
                        {{ __('crm.show.open_contact') }}
                        <x-ui.icon name="chevron-end" class="size-4" />
                    </a>
                @endif
            </x-ui.card>

            <x-ui.card :title="__('crm.show.source')">
                <dl class="flex flex-col gap-3 text-sm" data-lead="source">
                    @foreach ($source as $row)
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-stone-500">{{ $row['label'] }}</dt>
                            <dd class="break-words text-stone-900">
                                @if ($row['ltr'])
                                    <bdi dir="ltr" class="break-all">{{ $row['value'] }}</bdi>
                                @else
                                    <span dir="auto">{{ $row['value'] }}</span>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </x-ui.card>

            @include('leads.partials.erase-contact')
        </div>

        <x-ui.card :title="__('crm.show.activity')" class="lg:col-span-2">
            <div class="flex flex-col gap-6">
                @include('leads.partials.note-form', ['action' => route('leads.notes.store', $lead)])

                @include('leads.partials.timeline', ['activities' => $lead->activities, 'formType' => $lead->form_type, 'format' => $format])
            </div>
        </x-ui.card>
    </div>
</x-layouts::app>
