{{--
    The share kit's content (P2-13): the address with a copy button, the QR code with PNG
    and SVG downloads, and a ready message per language with WhatsApp and Telegram buttons.
    Copying is announced in a polite live region; without JavaScript the address stays
    selectable and the buttons send the ready text.
    $website, $share (ShareKit DTO). The card around it is websites/partials/share-kit.
--}}
<div class="flex flex-col gap-6" x-data="shareKit({ failed: {{ \Illuminate\Support\Js::from(__('share.copy_failed')) }} })">
    <div class="flex flex-col gap-1.5">
        <x-ui.label for="share-link">{{ __('share.link') }}</x-ui.label>
        <div class="flex flex-col gap-2 sm:flex-row">
            <input
                id="share-link"
                type="url"
                value="{{ $share->url }}"
                readonly
                dir="ltr"
                x-on:focus="$el.select()"
                class="block w-full min-w-0 rounded-lg border border-stone-300 bg-stone-50 px-3 py-2 text-sm text-stone-900 shadow-xs focus:border-brand-500 focus:outline-2 focus:outline-brand-500/25"
            >
            <div class="flex shrink-0 gap-2">
                <x-ui.button
                    variant="secondary"
                    icon="document-duplicate"
                    x-cloak
                    x-on:click="copy({{ \Illuminate\Support\Js::from($share->url) }}, {{ \Illuminate\Support\Js::from(__('share.copied')) }})"
                >{{ __('share.copy') }}</x-ui.button>
                <x-ui.button variant="ghost" :href="$share->url" target="_blank" rel="noopener" icon="globe">{{ __('publishing.actions.open') }}</x-ui.button>
            </div>
        </div>
    </div>

    <section class="flex flex-col gap-4 sm:flex-row sm:items-start" aria-labelledby="share-qr-title">
        <div
            role="img"
            aria-label="{{ __('share.qr.alt', ['address' => $share->host]) }}"
            class="size-40 shrink-0 self-center rounded-lg border border-stone-200 bg-white p-1 sm:self-start [&>svg]:size-full"
        >{!! $share->qrSvg !!}</div>
        <div class="flex flex-col gap-3">
            <h3 id="share-qr-title" class="text-sm font-semibold text-stone-900">{{ __('share.qr.title') }}</h3>
            <p class="text-sm text-stone-600">{{ __('share.qr.hint') }}</p>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="secondary" size="sm" icon="arrow-down-tray" :href="route('websites.qr-code.show', ['website' => $website, 'format' => 'png'])" download>{{ __('share.qr.png') }}</x-ui.button>
                <x-ui.button variant="secondary" size="sm" icon="arrow-down-tray" :href="route('websites.qr-code.show', ['website' => $website, 'format' => 'svg'])" download>{{ __('share.qr.svg') }}</x-ui.button>
            </div>
            <p class="text-xs text-stone-500">{{ __('share.qr.formats') }}</p>
        </div>
    </section>

    <section class="flex flex-col gap-4" aria-labelledby="share-messages-title">
        <div class="flex flex-col gap-1">
            <h3 id="share-messages-title" class="text-sm font-semibold text-stone-900">{{ __('share.messages.title') }}</h3>
            <p class="text-sm text-stone-600">{{ __('share.messages.hint') }}</p>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($share->messages as $message)
                <div class="flex flex-col gap-2" x-data="{ text: {{ \Illuminate\Support\Js::from($message->text) }} }">
                    <x-ui.label :for="'share-message-'.$message->locale->value">{{ __('share.messages.label', ['language' => $message->locale->nativeName()]) }}</x-ui.label>
                    <textarea
                        id="share-message-{{ $message->locale->value }}"
                        rows="4"
                        lang="{{ $message->locale->value }}"
                        dir="{{ $message->locale->direction() }}"
                        x-model="text"
                        class="block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-900 shadow-xs focus:border-brand-500 focus:outline-2 focus:outline-brand-500/25"
                    >{{ $message->text }}</textarea>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button
                            size="sm"
                            icon="chat"
                            :href="$message->whatsappUrl"
                            x-bind:href="whatsapp(text)"
                            target="_blank"
                            rel="noopener"
                            data-share="whatsapp"
                        >{{ __('share.messages.whatsapp') }}</x-ui.button>
                        <x-ui.button
                            variant="secondary"
                            size="sm"
                            icon="arrow-end"
                            :href="$message->telegramUrl"
                            x-bind:href="telegram({{ \Illuminate\Support\Js::from($message->url) }}, text)"
                            target="_blank"
                            rel="noopener"
                            data-share="telegram"
                        >{{ __('share.messages.telegram') }}</x-ui.button>
                        <x-ui.button
                            variant="ghost"
                            size="sm"
                            icon="document-duplicate"
                            x-cloak
                            x-on:click="copy(text, {{ \Illuminate\Support\Js::from(__('share.messages.copied')) }})"
                        >{{ __('share.messages.copy') }}</x-ui.button>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <div role="status" aria-live="polite" class="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex justify-center sm:inset-x-auto sm:end-6">
        <p x-cloak x-show="toast !== ''" x-text="toast" x-transition.opacity class="flex items-center gap-2 rounded-lg bg-stone-900 px-4 py-2.5 text-sm font-medium text-white shadow-lg"></p>
    </div>
</div>
