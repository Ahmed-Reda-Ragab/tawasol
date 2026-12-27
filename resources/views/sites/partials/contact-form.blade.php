{{--
    The contact form every theme shows, styled by the theme. It posts once lead intake
    is wired (P1-10); until then its button is disabled, and the preview says so.

    @include('sites.partials.contact-form', ['content' => $content, 'site' => $site, 'styles' => [
        'label' => '…', 'field' => '…', 'button' => '…', 'note' => '…',
    ]])
--}}
@php
    $language = $site->locale->value;
@endphp

<form class="flex flex-col gap-5" x-data x-on:submit.prevent>
    <label class="flex flex-col gap-2 {{ $styles['label'] }}">
        {{ __('site.contact.name', [], $language) }}
        <input type="text" name="name" autocomplete="name" required class="{{ $styles['field'] }}">
    </label>
    <div class="grid gap-5 sm:grid-cols-2">
        <label class="flex flex-col gap-2 {{ $styles['label'] }}">
            {{ __('site.contact.email', [], $language) }}
            <input type="email" name="email" autocomplete="email" dir="ltr" class="{{ $styles['field'] }}">
        </label>
        <label class="flex flex-col gap-2 {{ $styles['label'] }}">
            {{ __('site.contact.phone', [], $language) }}
            <input type="tel" name="phone" autocomplete="tel" dir="ltr" class="{{ $styles['field'] }}">
        </label>
    </div>
    <label class="flex flex-col gap-2 {{ $styles['label'] }}">
        {{ __('site.contact.message', [], $language) }}
        <textarea name="message" rows="5" required class="{{ $styles['field'] }}"></textarea>
    </label>

    <div class="flex flex-wrap items-center gap-4">
        <button type="submit" disabled class="{{ $styles['button'] }} disabled:cursor-not-allowed disabled:opacity-60">
            {{ filled($content['button_label'] ?? null) ? $content['button_label'] : __('sections.defaults.contact.button_label', [], $language) }}
        </button>
        @if ($site->preview)
            <p class="{{ $styles['note'] }}">{{ __('site.contact.preview_note', [], $language) }}</p>
        @endif
    </div>
</form>
