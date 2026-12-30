{{--
    Asks a signed-in user to agree to a new version of the terms (Q16). Someone who does not
    agree can still export their data, delete their workspace or sign out.
    App\Http\Controllers\TermsAcceptanceController.
--}}
<x-layouts::guest :title="__('legal.acceptance.title')">
    <div class="flex flex-col gap-5">
        <p class="text-sm text-stone-600">{{ __('legal.acceptance.intro') }}</p>
        <p class="text-sm text-stone-500">{{ __('legal.version', ['version' => $version]) }}</p>

        <form method="POST" action="{{ route('terms.acceptance.update') }}" class="flex flex-col gap-5">
            @csrf
            @method('PUT')
            <input type="hidden" name="version" value="{{ $version }}">

            <div class="flex flex-col gap-1.5">
                <div class="flex items-start gap-3">
                    <input id="terms" name="terms" type="checkbox" value="1" required @error('terms') aria-invalid="true" aria-describedby="terms-error" @enderror class="mt-0.5 size-4 shrink-0 rounded border-stone-300 text-brand-600 accent-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                    <label for="terms" class="text-sm text-stone-700">
                        {!! __('legal.signup.agree', [
                            'terms' => '<a href="'.e(route('legal.show', 'terms')).'" target="_blank" rel="noopener" class="font-medium text-brand-700 underline underline-offset-2 hover:text-brand-800">'.e(__('legal.documents.terms')).'</a>',
                            'privacy' => '<a href="'.e(route('legal.show', 'privacy')).'" target="_blank" rel="noopener" class="font-medium text-brand-700 underline underline-offset-2 hover:text-brand-800">'.e(__('legal.documents.privacy')).'</a>',
                        ]) !!}
                    </label>
                </div>
                <x-ui.error for="terms" />
                <x-ui.error for="version" />
            </div>

            <x-ui.button type="submit" class="w-full">{{ __('legal.acceptance.submit') }}</x-ui.button>
        </form>

        <div class="flex flex-col gap-3 border-t border-stone-200 pt-5 text-sm text-stone-600">
            <p>{{ __('legal.acceptance.decline') }}</p>
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <a href="{{ route('settings.data') }}" class="font-medium text-brand-700 hover:underline">{{ __('legal.acceptance.export') }}</a>
                <a href="{{ route('settings.account') }}" class="font-medium text-brand-700 hover:underline">{{ __('legal.acceptance.delete') }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="font-medium text-brand-700 hover:underline">{{ __('legal.acceptance.logout') }}</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts::guest>
