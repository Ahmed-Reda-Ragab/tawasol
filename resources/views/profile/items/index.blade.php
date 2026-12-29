{{--
    One profile list (P2-02): its items in the owner's order, with up and down buttons and an
    edit link, or an invitation to add the first one. Expects $collection (ProfileCollection),
    $items (ProfileItem models) and $localesInUse.
--}}
@php
    $key = $collection->value;
@endphp

<x-layouts::app :title="$collection->label()" :breadcrumbs="[['label' => __('profile.title'), 'url' => route('profile.edit')], ['label' => $collection->label()]]">
    <x-slot:actions>
        <x-ui.button :href="route($collection->route('create'))" icon="plus">{{ __("profile.collections.{$key}.new") }}</x-ui.button>
    </x-slot:actions>

    @include('partials.profile-nav')

    <p class="max-w-2xl text-sm text-stone-600">{{ __("profile.collections.{$key}.intro") }}</p>

    @if ($items->isEmpty())
        <x-ui.empty-state icon="user" :title="__('profile.collections.'.$key.'.empty_title')" :description="__('profile.collections.'.$key.'.empty_body')">
            <x-ui.button :href="route($collection->route('create'))" icon="plus">{{ __("profile.collections.{$key}.new") }}</x-ui.button>
        </x-ui.empty-state>
    @else
        <x-ui.table :caption="__('profile.collections.'.$key.'.caption')">
            <x-slot:head>
                <x-ui.table.th>{{ __('profile.list.item') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('profile.list.order') }}</x-ui.table.th>
                <x-ui.table.th><span class="sr-only">{{ __('profile.list.actions') }}</span></x-ui.table.th>
            </x-slot:head>

            @foreach ($items as $item)
                @php($name = $item->listTitle())
                <tr>
                    <x-ui.table.td>
                        <div class="flex flex-col gap-1">
                            <span dir="auto" class="font-medium text-stone-900">{{ $name }}</span>
                            @if (filled($detail = $item->listDetail()))
                                <span dir="auto" class="line-clamp-1 text-stone-500">{{ $detail }}</span>
                            @endif
                            @if ($localesInUse !== [])
                                <div class="flex flex-wrap gap-1">
                                    <x-ui.missing-translations :locales="\App\Support\Localization\Translations::missing($item, [$collection->titleAttribute()], $localesInUse)" />
                                </div>
                            @endif
                        </div>
                    </x-ui.table.td>
                    <x-ui.table.td>
                        <div class="flex gap-1">
                            @foreach (['up' => 'chevron-up', 'down' => 'chevron-down'] as $direction => $icon)
                                <form method="POST" action="{{ route('profile.items.position', ['collection' => $key, 'item' => $item->getKey()]) }}">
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
                                        <span class="sr-only">{{ __('profile.list.move_'.$direction, ['name' => $name]) }}</span>
                                    </x-ui.button>
                                </form>
                            @endforeach
                        </div>
                    </x-ui.table.td>
                    <x-ui.table.td class="text-end">
                        <a href="{{ route($collection->route('edit'), $item) }}" class="text-sm font-medium text-brand-700 hover:underline">
                            {{ __('profile.list.edit') }}<span class="sr-only">: {{ $name }}</span>
                        </a>
                    </x-ui.table.td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-layouts::app>
