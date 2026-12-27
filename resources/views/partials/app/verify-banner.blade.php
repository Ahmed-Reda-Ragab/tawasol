{{-- Reminds owners who have not confirmed their email; publishing needs it (roadmap P1-21). --}}
@php($user = auth()->user())

@if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
    <div role="status" class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <x-ui.icon name="warning" class="size-5" />
        <p class="flex-1">{{ __('auth.verify.banner') }}</p>
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="font-medium underline underline-offset-2 hover:text-amber-950 focus-visible:outline-2 focus-visible:outline-amber-700">{{ __('auth.verify.banner_action') }}</button>
        </form>
    </div>
@endif
