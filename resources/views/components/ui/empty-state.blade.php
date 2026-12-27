{{--
    Shown when a list has nothing yet; the slot holds the next action.
    <x-ui.empty-state icon="inbox" :title="__('…')" :description="__('…')">
        <x-ui.button href="…">…</x-ui.button>
    </x-ui.empty-state>
--}}
@props([
    'icon' => 'inbox',
    'title',
    'description' => null,
])

<div {{ $attributes->class('flex flex-col items-center gap-3 rounded-xl border border-dashed border-stone-300 bg-white px-6 py-12 text-center') }}>
    <div class="rounded-full bg-stone-100 p-3 text-stone-500">
        <x-ui.icon :name="$icon" class="size-6" />
    </div>

    <h3 class="text-base font-semibold text-stone-900">{{ $title }}</h3>

    @if (filled($description))
        <p class="max-w-sm text-sm text-stone-500">{{ $description }}</p>
    @endif

    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap justify-center gap-3 pt-2">{{ $slot }}</div>
    @endif
</div>
