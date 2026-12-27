{{--
    Data table that scrolls sideways on small screens.

    <x-ui.table :caption="__('…')">
        <x-slot:head>
            <x-ui.table.th>{{ __('…') }}</x-ui.table.th>
        </x-slot:head>
        @foreach ($leads as $lead)
            <tr><x-ui.table.td>…</x-ui.table.td></tr>
        @endforeach
    </x-ui.table>
--}}
@props([
    'caption' => null,
])

<div class="overflow-x-auto rounded-xl border border-stone-200 bg-white shadow-xs">
    <table {{ $attributes->class('min-w-full divide-y divide-stone-200 text-sm') }}>
        @if (filled($caption))
            <caption class="sr-only">{{ $caption }}</caption>
        @endif

        @isset($head)
            <thead class="bg-stone-50">
                <tr>{{ $head }}</tr>
            </thead>
        @endisset

        <tbody class="divide-y divide-stone-100">
            {{ $slot }}
        </tbody>
    </table>
</div>
