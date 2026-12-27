{{--
    <x-ui.card :title="__('…')" :description="__('…')">
        <x-slot:actions>…</x-slot:actions>     optional, beside the title
        …body…
        <x-slot:footer>…</x-slot:footer>       optional, e.g. form buttons
    </x-ui.card>
--}}
@props([
    'title' => null,
    'description' => null,
])

<section {{ $attributes->class('rounded-xl border border-stone-200 bg-white shadow-xs') }}>
    @if (filled($title) || isset($actions))
        <header class="flex flex-wrap items-start justify-between gap-4 border-b border-stone-200 px-5 py-4">
            <div class="flex flex-col gap-1">
                @if (filled($title))
                    <h2 class="text-base font-semibold text-stone-900">{{ $title }}</h2>
                @endif
                @if (filled($description))
                    <p class="text-sm text-stone-500">{{ $description }}</p>
                @endif
            </div>

            @isset($actions)
                <div class="flex items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    <div class="p-5">
        {{ $slot }}
    </div>

    @isset($footer)
        <footer class="flex flex-wrap items-center justify-end gap-3 rounded-b-xl border-t border-stone-200 bg-stone-50 px-5 py-3">
            {{ $footer }}
        </footer>
    @endisset
</section>
