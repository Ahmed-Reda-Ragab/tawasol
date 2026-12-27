{{--
    <x-ui.tabs :tabs="['general' => __('…'), 'seo' => __('…')]" :label="__('…')">
        <x-ui.tab-panel name="general">…</x-ui.tab-panel>
        <x-ui.tab-panel name="seo">…</x-ui.tab-panel>
    </x-ui.tabs>

    $tabs:    key => label
    $active:  key shown first (default: the first tab)
    $flagged: keys whose panel has a problem (e.g. validation errors); their tab gets a marker
--}}
@props([
    'tabs',
    'active' => null,
    'label' => null,
    'flagged' => [],
])

@php($active = (string) ($active ?? array_key_first($tabs)))

<div x-data="tabs(@js($active))" x-id="['tab', 'panel']" {{ $attributes->class('flex flex-col gap-4') }}>
    <div
        x-ref="tablist"
        role="tablist"
        @if ($label) aria-label="{{ $label }}" @endif
        x-on:keydown="onKeydown($event)"
        class="flex gap-1 overflow-x-auto shadow-[inset_0_-1px_0_var(--color-stone-200)]"
    >
        @foreach ($tabs as $key => $tabLabel)
            @php($key = (string) $key)

            <button
                type="button"
                role="tab"
                data-tab="{{ $key }}"
                aria-selected="{{ $key === $active ? 'true' : 'false' }}"
                tabindex="{{ $key === $active ? '0' : '-1' }}"
                x-bind:id="$id('tab', @js($key))"
                x-bind:aria-controls="$id('panel', @js($key))"
                x-bind:aria-selected="isActive(@js($key)).toString()"
                x-bind:tabindex="isActive(@js($key)) ? 0 : -1"
                x-bind:class="isActive(@js($key)) ? 'border-brand-600 text-brand-700' : 'border-transparent text-stone-500 hover:border-stone-300 hover:text-stone-700'"
                x-on:click="select(@js($key))"
                class="flex shrink-0 items-center gap-2 border-b-2 px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600"
            >
                {{ $tabLabel }}

                @if (in_array($key, $flagged, true))
                    <span class="size-2 rounded-full bg-red-500" aria-hidden="true"></span>
                    <span class="sr-only">({{ __('ui.has_errors') }})</span>
                @endif
            </button>
        @endforeach
    </div>

    {{ $slot }}
</div>
