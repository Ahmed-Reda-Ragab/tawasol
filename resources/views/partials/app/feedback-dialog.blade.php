{{--
    The feedback dialog of every dashboard page (P2-16), opened by partials/app/feedback-button.
    A category, a message, and the page it is sent from (feedback[url], set again from the
    address bar by feedbackForm, resources/js/components/feedback-form.js).

    With JavaScript the form is sent with fetch: errors show under the message and a thank-you
    replaces the form, without leaving the page (so the editor keeps unsaved work). Without it
    the form posts normally; its errors come back in the "feedback" bag and reopen the dialog.
--}}
@php
    $feedbackErrors = ($errors ?? new \Illuminate\Support\ViewErrorBag)->getBag('feedback');
    $categories = \App\Modules\Platform\Enums\FeedbackCategory::options();
    $chosen = old('feedback.category', \App\Modules\Platform\Enums\FeedbackCategory::Idea->value);
    $maxLength = \App\Modules\Platform\Http\Requests\StoreFeedbackRequest::MAX_LENGTH;
@endphp

<x-ui.modal name="feedback" :title="__('beta.feedback.title')" maxWidth="lg" x-init="{{ $feedbackErrors->any() ? '$el.showModal()' : '' }}">
    <div
        x-data="feedbackForm({{ \Illuminate\Support\Js::from([
            'failed' => __('beta.feedback.failed'),
            'throttled' => __('beta.feedback.throttled'),
        ]) }})"
        class="flex flex-col gap-4"
    >
        <div x-cloak x-show="sent" role="status" class="flex flex-col items-center gap-3 py-4 text-center">
            <x-ui.icon name="check-circle" class="size-10 text-emerald-600" />
            <p class="text-sm text-stone-700">{{ __('beta.feedback.sent') }}</p>
            <div class="flex flex-wrap justify-center gap-3">
                <x-ui.button variant="secondary" x-on:click="again()">{{ __('beta.feedback.again') }}</x-ui.button>
                <x-ui.button x-on:click="$dispatch('close-modal', 'feedback')">{{ __('ui.close') }}</x-ui.button>
            </div>
        </div>

        <form
            x-show="! sent"
            x-ref="form"
            method="POST"
            action="{{ route('feedback.store') }}"
            x-on:submit.prevent="submit()"
            class="flex flex-col gap-4"
        >
            @csrf
            <input type="hidden" name="feedback[url]" value="{{ request()->fullUrl() }}" x-ref="url">

            <p class="text-sm text-stone-600">{{ __('beta.feedback.intro') }}</p>

            <fieldset class="flex flex-col gap-2">
                <legend class="mb-1 text-sm font-medium text-stone-800">{{ __('beta.feedback.category') }}</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach ($categories as $value => $label)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800 has-checked:border-brand-600 has-checked:bg-brand-50 has-checked:text-brand-800 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-brand-600">
                            <input type="radio" name="feedback[category]" value="{{ $value }}" class="size-4 accent-brand-600" @checked($chosen === $value) required>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                <x-ui.error for="feedback[category]" bag="feedback" />
            </fieldset>

            <x-ui.textarea
                name="feedback[message]"
                :label="__('beta.feedback.message')"
                :hint="__('beta.feedback.message_hint', ['max' => $maxLength])"
                bag="feedback"
                rows="5"
                maxlength="{{ $maxLength }}"
                required
                dir="auto"
                aria-errormessage="feedback-message-live-error"
            />
            <p id="feedback-message-live-error" x-cloak x-show="error('feedback.message')" x-text="error('feedback.message')" class="-mt-2 text-sm text-red-600" role="alert"></p>
            <p x-cloak x-show="error('form')" x-text="error('form')" class="text-sm text-red-600" role="alert"></p>

            <p class="text-xs text-stone-500">{{ __('beta.feedback.page_note') }}</p>

            <div class="flex flex-wrap justify-end gap-3 border-t border-stone-200 pt-4">
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'feedback')">{{ __('beta.feedback.cancel') }}</x-ui.button>
                <x-ui.button type="submit" x-bind:disabled="sending" x-bind:aria-busy="sending.toString()">{{ __('beta.feedback.submit') }}</x-ui.button>
            </div>
        </form>
    </div>
</x-ui.modal>
