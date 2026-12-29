<x-layouts::app help="create-website" :title="__('websites.title')" :breadcrumbs="[['label' => __('websites.title')]]">
    @if ($remaining !== 0)
        <x-slot:actions>
            <x-ui.button :href="route('websites.create')" icon="plus">{{ __('websites.new') }}</x-ui.button>
        </x-slot:actions>
    @endif

    <p class="max-w-2xl text-sm text-stone-600">{{ __('websites.intro') }}</p>

    @if ($websites->isEmpty())
        <x-ui.empty-state icon="globe" :title="__('websites.empty.title')" :description="__('websites.empty.body')">
            @if ($remaining !== 0)
                <x-ui.button :href="route('websites.create')" icon="plus">{{ __('websites.new') }}</x-ui.button>
            @endif
        </x-ui.empty-state>
    @else
        <x-ui.table :caption="__('websites.list.caption')">
            <x-slot:head>
                <x-ui.table.th>{{ __('websites.list.website') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('websites.list.languages') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('websites.list.status') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('insights.week.title') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('websites.list.created') }}</x-ui.table.th>
                <x-ui.table.th><span class="sr-only">{{ __('websites.list.open') }}</span></x-ui.table.th>
            </x-slot:head>

            @foreach ($websites as $website)
                <tr>
                    <x-ui.table.td>
                        <div class="flex flex-col gap-1">
                            <a href="{{ route('websites.show', $website) }}" class="font-medium text-stone-900 hover:underline">{{ $website->name }}</a>
                            <span class="text-stone-500">{{ $presets->find($website->preset_key)?->name() }}</span>
                        </div>
                    </x-ui.table.td>
                    <x-ui.table.td class="whitespace-nowrap">
                        {{ collect($website->languages())->map(fn ($locale) => $locale->nativeName())->join(' · ') }}
                    </x-ui.table.td>
                    <x-ui.table.td>
                        <x-ui.badge :color="$website->status->color()">{{ $website->status->label() }}</x-ui.badge>
                    </x-ui.table.td>
                    <x-ui.table.td class="whitespace-nowrap tabular-nums">
                        {{ __('insights.week.summary', ['visits' => $format->number($week[$website->id]['visits'] ?? 0), 'leads' => $format->number($week[$website->id]['leads'] ?? 0)]) }}
                    </x-ui.table.td>
                    <x-ui.table.td class="whitespace-nowrap">{{ $format->date($website->created_at ?? now()) }}</x-ui.table.td>
                    <x-ui.table.td class="text-end">
                        <a href="{{ route('websites.show', $website) }}" class="text-sm font-medium text-brand-700 hover:underline">
                            {{ __('websites.list.open') }}<span class="sr-only">: {{ $website->name }}</span>
                        </a>
                    </x-ui.table.td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif

    @if ($remaining !== null)
        <p @class(['text-sm', 'text-stone-500' => $remaining > 0, 'text-amber-800' => $remaining === 0])>
            {{ trans_choice('websites.remaining', $remaining, ['count' => $remaining]) }}
        </p>
    @endif
</x-layouts::app>
