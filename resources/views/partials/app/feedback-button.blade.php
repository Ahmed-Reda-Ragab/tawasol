{{-- The feedback button in the dashboard's top bar (P2-16). It opens the dialog of partials/app/feedback-dialog. --}}
<button
    type="button"
    x-on:click="$dispatch('open-modal', 'feedback')"
    aria-haspopup="dialog"
    class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-sm font-medium text-stone-700 hover:bg-stone-100 hover:text-stone-900 focus-visible:outline-2 focus-visible:outline-brand-600"
>
    <x-ui.icon name="chat" class="size-4" />
    <span>{{ __('beta.feedback.button') }}</span>
</button>
