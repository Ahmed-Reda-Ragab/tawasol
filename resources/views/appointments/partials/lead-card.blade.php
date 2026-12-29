{{--
    A lead's appointment (P3-16) on the lead page: its status, the time asked for or set, and a
    link to manage it. $appointment.
--}}
@php
    $format = new \App\Support\Localization\LocalizedFormatter(\App\Enums\Locale::current(), $appointment->timezone ?? \App\Support\Localization\LocalizedFormatter::DEFAULT_TIMEZONE);
    $start = $appointment->localStart();
@endphp

<x-ui.card :title="__('appointments.lead_card.title')">
    <div class="flex flex-col gap-3 text-sm" data-lead="appointment">
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.badge :color="$appointment->status->color()">{{ $appointment->status->label() }}</x-ui.badge>
        </div>
        <p class="text-stone-800">
            @if ($start !== null && $appointment->status !== \App\Modules\Crm\Enums\AppointmentStatus::Requested)
                {{ __('appointments.confirmed_for', ['time' => $format->dayAndTime($start)]) }}
            @else
                {{ __('appointments.requested_for', ['time' => $appointment->requestedText($format)]) }}
            @endif
        </p>
        <div>
            <x-ui.button variant="secondary" size="sm" :href="route('appointments.show', $appointment)">{{ __('appointments.lead_card.open') }}</x-ui.button>
        </div>
    </div>
</x-ui.card>
