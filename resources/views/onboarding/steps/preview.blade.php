{{--
    Step 5: the generated website in a frame (the owner's draft preview), with links to
    the full preview in each of its languages.
    $website.
--}}
@if ($website !== null)
    @php($languages = $website->languages())

    <div class="flex flex-col gap-4">
        <div class="overflow-hidden rounded-lg border border-stone-200 bg-stone-100">
            <iframe
                src="{{ route('websites.preview', ['website' => $website, 'embed' => 1]) }}"
                title="{{ __('onboarding.steps.preview.frame') }}"
                class="block h-[32rem] w-full bg-white sm:h-[40rem]"
            ></iframe>
        </div>

        <div class="flex flex-wrap gap-x-4 gap-y-2 text-sm">
            @foreach ($languages as $locale)
                <a href="{{ route('websites.preview', ['website' => $website, 'lang' => $locale->value]) }}" target="_blank" class="inline-flex items-center gap-1.5 font-medium text-brand-700 hover:underline">
                    <x-ui.icon name="eye" class="size-4" />
                    {{ count($languages) > 1 ? __('onboarding.steps.preview.open_in', ['language' => $locale->nativeName()]) : __('onboarding.steps.preview.open') }}
                </a>
            @endforeach
        </div>
    </div>
@endif
