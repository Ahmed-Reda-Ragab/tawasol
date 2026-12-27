<x-layouts::app :title="__('services.title')" :breadcrumbs="[['label' => __('services.title')]]">
    <x-slot:actions>
        <x-ui.button :href="route('services.create')" icon="plus">{{ __('services.new') }}</x-ui.button>
    </x-slot:actions>

    <p class="max-w-2xl text-sm text-stone-600">{{ __('services.intro') }}</p>

    @if ($services->isEmpty())
        <x-ui.empty-state icon="briefcase" :title="__('services.empty.title')" :description="__('services.empty.body')">
            <x-ui.button :href="route('services.create')" icon="plus">{{ __('services.new') }}</x-ui.button>
        </x-ui.empty-state>
    @else
        <x-ui.table :caption="__('services.list.caption')">
            <x-slot:head>
                <x-ui.table.th>{{ __('services.list.service') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('services.list.price') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('services.list.status') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('services.list.order') }}</x-ui.table.th>
                <x-ui.table.th><span class="sr-only">{{ __('services.list.actions') }}</span></x-ui.table.th>
            </x-slot:head>

            @foreach ($services as $service)
                <tr>
                    <x-ui.table.td>
                        <div class="flex flex-col gap-1">
                            <span class="font-medium text-stone-900">{{ $service->name }}</span>
                            @if ($service->summary)
                                <span class="line-clamp-1 text-stone-500">{{ $service->summary }}</span>
                            @endif
                            @if ($localesInUse !== [])
                                <div class="flex flex-wrap gap-1">
                                    <x-ui.missing-translations :locales="\App\Support\Localization\Translations::missing($service, ['name'], $localesInUse)" />
                                </div>
                            @endif
                        </div>
                    </x-ui.table.td>
                    <x-ui.table.td class="whitespace-nowrap">{{ $service->formattedPrice() ?? '—' }}</x-ui.table.td>
                    <x-ui.table.td>
                        <x-ui.badge :color="$service->is_active ? 'green' : 'stone'">
                            {{ $service->is_active ? __('services.list.active') : __('services.list.inactive') }}
                        </x-ui.badge>
                    </x-ui.table.td>
                    <x-ui.table.td>
                        <div class="flex gap-1">
                            @foreach (['up' => 'chevron-up', 'down' => 'chevron-down'] as $direction => $icon)
                                <form method="POST" action="{{ route('services.position.update', $service) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="direction" value="{{ $direction }}">
                                    <x-ui.button
                                        type="submit"
                                        variant="ghost"
                                        size="sm"
                                        :disabled="$direction === 'up' ? $loop->parent->first : $loop->parent->last"
                                    >
                                        <x-ui.icon :name="$icon" class="size-4" />
                                        <span class="sr-only">{{ __('services.list.move_'.$direction, ['name' => $service->name]) }}</span>
                                    </x-ui.button>
                                </form>
                            @endforeach
                        </div>
                    </x-ui.table.td>
                    <x-ui.table.td class="text-end">
                        <a href="{{ route('services.edit', $service) }}" class="text-sm font-medium text-brand-700 hover:underline">
                            {{ __('services.list.edit') }}<span class="sr-only">: {{ $service->name }}</span>
                        </a>
                    </x-ui.table.td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-layouts::app>
