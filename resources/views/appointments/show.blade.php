{{--
    One appointment (P3-16, plan §7.3): what the visitor asked for and the decision so far,
    quick contacts, then the owner's forms: confirm with a date, time and length (by email
    with a calendar file, a pre-filled WhatsApp message, or neither), propose another time,
    and the later statuses. Times read in the appointment's time zone. Visitor text gets
    dir="auto"; phone numbers and emails are isolated left to right.
--}}
@php
    $name = $contact->displayName();
    $start = $appointment->localStart();
    $proposal = $appointment->localProposal();
    $quickActions = array_filter([
        'call' => ['href' => $links['call'], 'icon' => 'phone-call', 'label' => __('appointments.show.call')],
        'whatsapp' => ['href' => $links['whatsapp'], 'icon' => 'chat', 'label' => __('appointments.show.whatsapp')],
        'email' => ['href' => $links['email'], 'icon' => 'envelope', 'label' => __('appointments.show.send_email')],
    ], static fn (array $action): bool => $action['href'] !== null);
@endphp

<x-layouts::app help="appointments"
    :title="$name"
    :breadcrumbs="[['label' => __('appointments.title'), 'url' => route('appointments.index')], ['label' => $name]]"
>
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center gap-2 text-sm text-stone-600">
            <x-ui.badge :color="$appointment->status->color()">{{ $appointment->status->label() }}</x-ui.badge>
            <span>{{ __('appointments.requested_for', ['time' => $appointment->requestedText($format)]) }}</span>
        </div>

        @if (is_string($whatsappLink) && str_starts_with($whatsappLink, 'https://wa.me/'))
            <div role="status" class="flex flex-wrap items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                <span>{{ __('appointments.show.whatsapp_ready') }}</span>
                <a href="{{ $whatsappLink }}" target="_blank" rel="noopener noreferrer" data-appointment="whatsapp" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                    <x-ui.icon name="chat" class="size-5" />
                    {{ __('appointments.show.open_whatsapp') }}
                </a>
            </div>
        @endif

        @if ($quickActions !== [])
            <div role="group" aria-label="{{ __('appointments.show.actions') }}" class="grid grid-cols-3 gap-2 sm:flex sm:flex-wrap">
                @foreach ($quickActions as $action => $link)
                    <a
                        href="{{ $link['href'] }}"
                        @if ($action === 'whatsapp') target="_blank" rel="noopener noreferrer" @endif
                        class="inline-flex min-h-11 flex-col items-center justify-center gap-1 rounded-xl border border-stone-300 bg-white px-3 py-2 text-sm font-medium text-stone-700 shadow-xs hover:bg-stone-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:flex-row sm:gap-2 sm:px-4"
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
            <x-ui.card :title="__('appointments.show.request')">
                <dl class="divide-y divide-stone-100 text-sm" data-appointment="details">
                    @foreach (array_filter([
                        __('appointments.show.requested') => $appointment->requestedText($format),
                        __('appointments.show.scheduled') => $start !== null ? $format->dayAndTime($start) : null,
                        __('appointments.show.duration') => $start !== null && $appointment->duration_minutes !== null ? __('appointments.show.minutes', ['count' => $appointment->duration_minutes]) : null,
                        __('appointments.show.proposed') => $proposal !== null ? $format->dayAndTime($proposal) : null,
                        __('appointments.show.website') => $websiteName,
                        __('appointments.show.received') => $appointment->created_at !== null ? $format->dateTime($appointment->created_at) : null,
                    ], static fn (?string $value): bool => $value !== null) as $label => $value)
                        <div class="flex flex-col gap-1 py-3 first:pt-0 sm:grid sm:grid-cols-3 sm:gap-4">
                            <dt class="font-medium text-stone-500">{{ $label }}</dt>
                            <dd class="text-stone-900 sm:col-span-2" dir="auto">{{ $value }}</dd>
                        </div>
                    @endforeach
                    <div class="flex flex-col gap-1 py-3 last:pb-0 sm:grid sm:grid-cols-3 sm:gap-4">
                        <dt class="font-medium text-stone-500">{{ __('appointments.show.notes') }}</dt>
                        <dd class="whitespace-pre-line break-words text-stone-900 sm:col-span-2" dir="auto">{{ filled($appointment->notes) ? $appointment->notes : __('appointments.show.no_notes') }}</dd>
                    </div>
                </dl>
                @if ($appointment->sensitive)
                    <p class="mt-4 rounded-lg bg-stone-50 px-3 py-2 text-sm text-stone-600">{{ __('appointments.show.sensitive') }}</p>
                @endif
            </x-ui.card>

            @if ($canConfirm)
                <x-ui.card :title="$start !== null ? __('appointments.confirm.title_again') : __('appointments.confirm.title')" :description="__('appointments.confirm.intro')">
                    <form method="POST" action="{{ route('appointments.confirmation.store', $appointment) }}" class="flex flex-col gap-4" data-appointment="confirm">
                        @csrf
                        <div class="grid gap-4 sm:grid-cols-3">
                            <x-ui.input type="date" name="date" id="confirm-date" :label="__('appointments.fields.date')" :value="$defaults['date']" required dir="ltr" />
                            <x-ui.input type="time" name="time" id="confirm-time" :label="__('appointments.fields.time')" :value="$defaults['time']" required dir="ltr" />
                            <x-ui.select name="duration" id="confirm-duration" :label="__('appointments.fields.duration')" :options="collect($durations)->mapWithKeys(static fn (int $minutes): array => [$minutes => __('appointments.show.minutes', ['count' => $minutes])])->all()" :value="$defaults['duration']" />
                        </div>
                        @include('appointments.partials.notify', ['form' => 'confirm', 'choices' => $notifyChoices, 'canEmail' => $canEmail, 'canWhatsapp' => $canWhatsapp, 'bag' => 'default'])
                        <div>
                            <x-ui.button type="submit">{{ __('appointments.confirm.submit') }}</x-ui.button>
                        </div>
                    </form>
                </x-ui.card>
            @endif

            @if ($canPropose)
                <x-ui.card :title="__('appointments.propose.title')" :description="__('appointments.propose.intro')">
                    <form method="POST" action="{{ route('appointments.proposal.store', $appointment) }}" class="flex flex-col gap-4" data-appointment="propose">
                        @csrf
                        <div class="grid gap-4 sm:grid-cols-3">
                            <x-ui.input type="date" name="date" id="propose-date" bag="propose" :label="__('appointments.fields.date')" :value="$defaults['date']" required dir="ltr" />
                            <x-ui.input type="time" name="time" id="propose-time" bag="propose" :label="__('appointments.fields.time')" :value="$defaults['time']" required dir="ltr" />
                        </div>
                        @include('appointments.partials.notify', ['form' => 'propose', 'choices' => $notifyChoices, 'canEmail' => $canEmail, 'canWhatsapp' => $canWhatsapp, 'bag' => 'propose'])
                        <div>
                            <x-ui.button type="submit" variant="secondary">{{ __('appointments.propose.submit') }}</x-ui.button>
                        </div>
                    </form>
                </x-ui.card>
            @endif
        </div>

        <div class="flex flex-col gap-6">
            <x-ui.card :title="__('appointments.show.contact')">
                <dl class="flex flex-col gap-3 text-sm">
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-stone-500">{{ __('appointments.show.name') }}</dt>
                        <dd class="break-words text-stone-900" dir="auto">{{ $contact->name ?? __('appointments.show.not_given') }}</dd>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-stone-500">{{ __('appointments.show.phone') }}</dt>
                        <dd class="text-stone-900"><bdi dir="ltr">{{ $contact->phone ?? $contact->phone_e164 ?? __('appointments.show.not_given') }}</bdi></dd>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-stone-500">{{ __('appointments.show.email') }}</dt>
                        <dd class="break-all text-stone-900"><bdi dir="ltr">{{ $contact->email ?? __('appointments.show.not_given') }}</bdi></dd>
                    </div>
                </dl>
                <x-slot:footer>
                    <x-ui.button variant="secondary" size="sm" :href="route('leads.show', $appointment->lead_id)">{{ __('appointments.show.lead') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.card>

            <x-ui.card :title="__('appointments.status_form.title')" :description="__('appointments.status_form.intro')">
                @if ($nextStatuses === [])
                    <p class="text-sm text-stone-500">{{ __('appointments.status_form.none') }}</p>
                @else
                    <form method="POST" action="{{ route('appointments.status.update', $appointment) }}" class="flex flex-col gap-4" data-appointment="status">
                        @csrf
                        @method('PUT')
                        <x-ui.select
                            name="status"
                            :label="__('appointments.fields.status')"
                            :options="collect($nextStatuses)->mapWithKeys(static fn ($status): array => [$status->value => $status->label()])->all()"
                        />
                        <div>
                            <x-ui.button type="submit" variant="secondary">{{ __('appointments.status_form.submit') }}</x-ui.button>
                        </div>
                    </form>
                @endif
            </x-ui.card>
        </div>
    </div>
</x-layouts::app>
