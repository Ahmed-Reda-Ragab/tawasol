{{--
    Modal on the native <dialog>: the browser traps focus, closes on Escape and
    returns focus to the opener. Clicking the backdrop closes it too.

    <x-ui.button x-on:click="$dispatch('open-modal', 'delete-website')">…</x-ui.button>

    <x-ui.modal name="delete-website" :title="__('…')">
        …
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'delete-website')">…</x-ui.button>
            <x-ui.button variant="danger" type="submit" form="delete-form">…</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    Sizes (maxWidth): sm · md (default) · lg · xl
--}}
@props([
    'name',
    'title' => null,
    'maxWidth' => 'md',
])

@php
    $widthClass = match ($maxWidth) {
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-2xl',
        default => throw new InvalidArgumentException("Unknown modal width [{$maxWidth}]."),
    };
@endphp

<dialog
    x-data
    x-on:open-modal.window="if ($event.detail === @js($name)) $el.showModal()"
    x-on:close-modal.window="if ($event.detail === @js($name)) $el.close()"
    x-on:click.self="$el.close()"
    @if ($title) aria-labelledby="{{ $name }}-title" @endif
    {{ $attributes->class("m-auto w-[calc(100%-2rem)] {$widthClass} rounded-xl bg-white p-0 text-stone-900 shadow-xl backdrop:bg-stone-900/50") }}
>
    <div class="flex flex-col gap-4 p-6">
        <div class="flex items-start justify-between gap-4">
            @if ($title)
                <h2 id="{{ $name }}-title" class="text-lg font-semibold">{{ $title }}</h2>
            @endif

            <button
                type="button"
                x-on:click="$el.closest('dialog').close()"
                class="-m-1.5 ms-auto rounded-md p-1.5 text-stone-500 hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-brand-600"
            >
                <span class="sr-only">{{ __('ui.close') }}</span>
                <x-ui.icon name="x" class="size-5" />
            </button>
        </div>

        <div class="text-sm text-stone-700">
            {{ $slot }}
        </div>
    </div>

    @isset($footer)
        <div class="flex flex-wrap justify-end gap-3 rounded-b-xl border-t border-stone-200 bg-stone-50 px-6 py-4">
            {{ $footer }}
        </div>
    @endisset
</dialog>
