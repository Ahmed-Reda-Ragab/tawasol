<x-layouts::guest :title="__('auth.verify.title')">
    <p class="text-sm text-stone-600">{{ __('auth.verify.intro', ['email' => auth()->user()->email]) }}</p>

    <div class="mt-6 flex flex-col gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-ui.button type="submit" class="w-full">{{ __('auth.verify.resend') }}</x-ui.button>
        </form>

        <x-ui.button :href="route('dashboard')" variant="secondary" class="w-full">{{ __('auth.verify.later') }}</x-ui.button>
    </div>
</x-layouts::guest>
