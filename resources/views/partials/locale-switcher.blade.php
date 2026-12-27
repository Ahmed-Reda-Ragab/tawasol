{{-- Switches the interface language. Each option is labelled in its own language. --}}
@php($currentLocale = \App\Enums\Locale::current())

<form method="POST" action="{{ route('locale.update') }}" class="flex items-center gap-1">
    @csrf
    <x-ui.icon name="language" class="size-5 text-stone-500" />
    <span class="sr-only">{{ __('ui.switch_language') }}</span>

    @foreach (\App\Enums\Locale::cases() as $option)
        @continue($option === $currentLocale)

        <button
            type="submit"
            name="locale"
            value="{{ $option->value }}"
            lang="{{ $option->value }}"
            class="rounded-md px-2 py-1 text-sm font-medium text-stone-700 hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-brand-600"
        >
            {{ $option->nativeName() }}
        </button>
    @endforeach
</form>
