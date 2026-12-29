{{--
    One lead (P1-13): badges, quick actions (call, WhatsApp, email) and the status
    change first, then the form answers with the labels the visitor saw, the
    contact (with its appointment, P3-16), the source and the timeline. Visitor text gets dir="auto"; phone
    numbers and emails are isolated left to right.
--}}
@php
    $name = $contact->displayName();
    $quickActions = array_filter([
        'call' => ['href' => $links['call'], 'icon' => 'phone-call', 'label' => __('crm.show.call')],
        'whatsapp' => ['href' => $links['whatsapp'], 'icon' => 'chat', 'label' => __('crm.show.whatsapp')],
        'email' => ['href' => $links['email'], 'icon' => 'envelope', 'label' => __('crm.show.email')],
    ], static fn (array $action): bool => $action['href'] !== null);
@endphp

<x-layouts::app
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

        <form method="POST" action="{{ route('leads.update', $lead) }}" class="flex items-end gap-2 sm:max-w-md">
            @csrf
            @method('PATCH')

            <div class="min-w-0 flex-1">
                <x-ui.select
                    name="status"
                    :label="__('crm.show.status_field')"
                    :options="collect($statuses)->mapWithKeys(static fn ($status): array => [$status->value => $status->label()])->all()"
                    :value="$lead->status"
                />
            </div>

            <x-ui.button type="submit">{{ __('crm.show.save_status') }}</x-ui.button>
        </form>
    </div>

    <div class="grid gap-6 lg:grid-cols-3 lg:grid-rows-[auto_1fr] lg:items-start">
        <x-ui.card :title="__('crm.show.answers')" :description="__('crm.show.answers_intro')" class="lg:col-span-2">
            @if ($answers === [])
                <p class="text-sm text-stone-500">{{ __('crm.show.no_answers') }}</p>
            @else
                <dl class="divide-y divide-stone-100" data-lead="answers">
                    @foreach ($answers as $answer)
                        <div class="flex flex-col gap-1 py-3 first:pt-0 last:pb-0 sm:grid sm:grid-cols-3 sm:gap-4">
                            <dt class="text-sm font-medium text-stone-500" dir="auto">{{ $answer['label'] }}</dt>
                            <dd class="min-w-0 text-sm break-words text-stone-900 sm:col-span-2">
                                @if ($answer['text'] === null)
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
                </dl>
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
        </div>

        <x-ui.card :title="__('crm.show.activity')" class="lg:col-span-2">
            <ol class="flex flex-col gap-4" data-lead="timeline">
                @foreach ($lead->activities as $activity)
                    <li class="flex gap-3">
                        <span class="mt-1.5 size-2 shrink-0 rounded-full bg-stone-300" aria-hidden="true"></span>
                        <div class="flex min-w-0 flex-col gap-0.5">
                            <p class="text-sm text-stone-800">{{ $activity->summary($lead->form_type) }}</p>
                            <time class="text-xs text-stone-500" datetime="{{ $activity->occurred_at->toIso8601String() }}" title="{{ $format->dateTime($activity->occurred_at) }}">{{ $format->relative($activity->occurred_at) }}</time>
                        </div>
                    </li>
                @endforeach
            </ol>
        </x-ui.card>
    </div>
</x-layouts::app>
