{{-- After joining the beta waitlist (P2-16, WaitlistController::show). The same page for every address. --}}
<x-layouts::guest :title="__('beta.waitlist.thanks_title')">
    <div role="status" class="flex flex-col items-center gap-3 text-center">
        <x-ui.icon name="check-circle" class="size-10 text-emerald-600" />
        <p class="text-sm leading-relaxed text-stone-700">{{ __('beta.waitlist.thanks_body') }}</p>
        <a href="{{ url('/') }}" class="mt-2 text-sm font-medium text-brand-700 hover:text-brand-800">{{ __('beta.waitlist.back_home') }}</a>
    </div>
</x-layouts::guest>
