{{--
    Appointment requests (P3-16, plan §7.3): the requests waiting for an answer, the upcoming
    confirmed appointments (soonest first) and the most recent closed ones.
--}}
<x-layouts::app help="appointments" :title="__('appointments.title')" :breadcrumbs="[['label' => __('appointments.title')]]">
    <p class="max-w-2xl text-sm text-stone-600">{{ __('appointments.intro') }}</p>

    @if ($requests->isEmpty() && $upcoming->isEmpty() && $past->isEmpty())
        <x-ui.empty-state icon="calendar" :title="__('appointments.empty.title')" :description="__('appointments.empty.body')">
            <x-ui.button :href="route('websites.index')" variant="secondary">{{ __('appointments.empty.action') }}</x-ui.button>
        </x-ui.empty-state>
    @else
        <div class="flex flex-col gap-6">
            @foreach ([
                'requests' => [$requests, 'no_requests'],
                'upcoming' => [$upcoming, 'no_upcoming'],
                'past' => [$past, 'no_past'],
            ] as $list => [$items, $emptyKey])
                <x-ui.card :title="__('appointments.lists.'.$list)" :description="__('appointments.lists.'.$list.'_intro')">
                    @if ($items->isEmpty())
                        <p class="text-sm text-stone-500">{{ __('appointments.lists.'.$emptyKey) }}</p>
                    @else
                        <ul class="-my-3 divide-y divide-stone-100" data-appointments="{{ $list }}">
                            @foreach ($items as $appointment)
                                @include('appointments.partials.row', ['appointment' => $appointment, 'websiteNames' => $websiteNames])
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            @endforeach
        </div>
    @endif
</x-layouts::app>
