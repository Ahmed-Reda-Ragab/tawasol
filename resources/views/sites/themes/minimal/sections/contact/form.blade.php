{{--
    Minimal · Contact · form. The form posts once lead intake is wired (P1-10); until then
    it renders with its button disabled, and the preview says so.
--}}
@php
    $language = $site->locale->value;
    $email = ($content['show_email'] ?? false) ? $site->profile?->publicEmail : null;
    $phone = ($content['show_phone'] ?? false) ? $site->profile?->publicPhone : null;
    $fieldClasses = 'block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-900 shadow-xs focus:border-brand-500 focus:outline-2 focus:outline-brand-500/25';
@endphp

<section id="{{ $anchor }}" class="bg-stone-50 px-6 py-16 sm:py-20">
    <div class="mx-auto flex max-w-2xl flex-col gap-8">
        <div class="flex flex-col gap-3">
            @if (filled($content['title'] ?? null))
                <h2 class="text-3xl font-bold text-stone-900">{{ $content['title'] }}</h2>
            @endif
            @if (filled($content['intro'] ?? null))
                <p class="text-lg text-stone-600">{{ $content['intro'] }}</p>
            @endif
        </div>

        <form class="flex flex-col gap-4" x-data x-on:submit.prevent>
            <label class="flex flex-col gap-1.5 text-sm font-medium text-stone-800">
                {{ __('site.contact.name', [], $language) }}
                <input type="text" name="name" autocomplete="name" required class="{{ $fieldClasses }}">
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="flex flex-col gap-1.5 text-sm font-medium text-stone-800">
                    {{ __('site.contact.email', [], $language) }}
                    <input type="email" name="email" autocomplete="email" dir="ltr" class="{{ $fieldClasses }}">
                </label>
                <label class="flex flex-col gap-1.5 text-sm font-medium text-stone-800">
                    {{ __('site.contact.phone', [], $language) }}
                    <input type="tel" name="phone" autocomplete="tel" dir="ltr" class="{{ $fieldClasses }}">
                </label>
            </div>
            <label class="flex flex-col gap-1.5 text-sm font-medium text-stone-800">
                {{ __('site.contact.message', [], $language) }}
                <textarea name="message" rows="5" required class="{{ $fieldClasses }}"></textarea>
            </label>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" disabled class="rounded-lg bg-brand-600 px-6 py-3 font-semibold text-white shadow-sm disabled:cursor-not-allowed disabled:opacity-60">
                    {{ filled($content['button_label'] ?? null) ? $content['button_label'] : __('sections.defaults.contact.button_label', [], $language) }}
                </button>
                @if ($site->preview)
                    <p class="text-sm text-stone-500">{{ __('site.contact.preview_note', [], $language) }}</p>
                @endif
            </div>
        </form>

        @if ($email || $phone)
            <div class="flex flex-col gap-2 border-t border-stone-200 pt-6">
                <p class="text-sm font-medium text-stone-500">{{ __('site.contact.direct', [], $language) }}</p>
                <div class="flex flex-wrap gap-x-6 gap-y-2">
                    @if ($email)
                        <a href="mailto:{{ $email }}" dir="ltr" class="font-medium text-brand-700 hover:underline">{{ $email }}</a>
                    @endif
                    @if ($phone)
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" dir="ltr" class="font-medium text-brand-700 hover:underline">{{ $phone }}</a>
                    @endif
                </div>
            </div>
        @endif
    </div>
</section>
