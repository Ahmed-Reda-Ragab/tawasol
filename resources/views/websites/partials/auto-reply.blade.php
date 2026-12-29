{{--
    The website's auto-reply (P3-09): on or off, and its text in each of the website's
    languages (the default text until the owner writes their own). Sent to visitors who
    leave an email, in their language; never for spam. Takes effect at once.
    $website: Website · $autoReply: AutoReplySettings
--}}
<x-ui.card :title="__('websites.auto_reply.title')" :description="__('websites.auto_reply.description')" data-website="auto-reply">
    <x-slot:actions>
        @if ($autoReply->enabled)
            <x-ui.badge color="green">{{ __('websites.auto_reply.on') }}</x-ui.badge>
        @else
            <x-ui.badge>{{ __('websites.auto_reply.off') }}</x-ui.badge>
        @endif
    </x-slot:actions>

    <form method="POST" action="{{ route('websites.auto-reply.update', $website) }}" class="flex flex-col gap-4">
        @csrf
        @method('PUT')

        <x-ui.checkbox name="enabled" :label="__('websites.auto_reply.enabled')" :hint="__('websites.auto_reply.enabled_hint')" :checked="$autoReply->enabled" />

        @foreach ($website->languages() as $language)
            <x-ui.textarea
                :name="'text['.$language->value.']'"
                :label="__('websites.auto_reply.text_in', ['language' => $language->nativeName()])"
                :value="$autoReply->textFor($language)"
                :hint="$loop->last ? __('websites.auto_reply.text_hint') : null"
                rows="4"
                maxlength="{{ \App\Modules\Sites\Services\AutoReplySettings::TEXT_MAX_LENGTH }}"
                dir="{{ $language->direction() }}"
                lang="{{ $language->value }}"
            />
        @endforeach

        <div>
            <x-ui.button type="submit" variant="secondary">{{ __('websites.auto_reply.save') }}</x-ui.button>
        </div>
    </form>
</x-ui.card>
