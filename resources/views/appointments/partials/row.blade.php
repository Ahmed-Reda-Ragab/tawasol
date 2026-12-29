{{--
    One appointment in a list of appointments.index: the visitor, the time (asked, proposed or
    confirmed), the website and the status; the whole row is the link. Visitor text gets dir="auto".
    $appointment, $websiteNames.
--}}
@php
    $format = new \App\Support\Localization\LocalizedFormatter(\App\Enums\Locale::current(), $appointment->timezone ?? \App\Support\Localization\LocalizedFormatter::DEFAULT_TIMEZONE);
    $start = $appointment->localStart();
    $proposal = $appointment->localProposal();
    $time = match (true) {
        $start !== null && $appointment->status !== \App\Modules\Crm\Enums\AppointmentStatus::Requested => __('appointments.confirmed_for', ['time' => $format->dayAndTime($start)]),
        $proposal !== null => __('appointments.proposed_for', ['time' => $format->dayAndTime($proposal)]),
        default => __('appointments.requested_for', ['time' => $appointment->requestedText($format)]),
    };
    $websiteName = $appointment->website_id !== null ? ($websiteNames[$appointment->website_id] ?? __('appointments.removed_website')) : null;
@endphp

<li>
    <a
        href="{{ route('appointments.show', $appointment) }}"
        class="flex flex-col gap-1.5 py-3 hover:bg-stone-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
    >
        <span class="flex min-w-0 flex-col gap-0.5">
            <span class="truncate font-medium text-stone-900" dir="auto">{{ $appointment->contact->displayName() }}</span>
            <span class="text-sm text-stone-600">{{ $time }}</span>
        </span>
        <span class="flex shrink-0 items-center gap-3 text-sm text-stone-500">
            @if ($websiteName !== null)
                <span class="max-w-40 truncate" dir="auto">{{ $websiteName }}</span>
            @endif
            <x-ui.badge :color="$appointment->status->color()">{{ $appointment->status->label() }}</x-ui.badge>
        </span>
    </a>
</li>
