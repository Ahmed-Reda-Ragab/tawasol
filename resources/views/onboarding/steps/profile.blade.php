{{--
    Step 3: the owner's name and headline and up to three services, in each website
    language (the first one required). Each input carries its language and direction.
    $locales (list<Locale>, the default first), $names and $headlines (by locale code),
    $services (list of names by locale code), $maxServices.
    The profile and services are the workspace's, shared by every website it has (P4-08).
--}}
@php($bilingual = count($locales) > 1)

<div class="flex flex-col gap-6">
    <p class="flex items-start gap-2 rounded-lg bg-stone-50 px-3 py-2 text-sm text-stone-600" data-shared-profile>
        <x-ui.icon name="info" class="mt-0.5 size-4 shrink-0" />
        <span>{{ __('onboarding.steps.profile.shared') }}</span>
    </p>

    @foreach ($locales as $locale)
        <fieldset class="flex flex-col gap-4">
            @if ($bilingual)
                <legend class="mb-1 text-sm font-semibold text-stone-900">{{ $locale->nativeName() }}</legend>
            @endif

            <x-ui.input
                name="name[{{ $locale->value }}]"
                :label="__('onboarding.fields.name')"
                :value="$names[$locale->value] ?? null"
                :hint="$loop->first ? __('onboarding.hints.name') : __('onboarding.hints.second_language')"
                :required="$loop->first"
                maxlength="120"
                lang="{{ $locale->value }}"
                dir="{{ $locale->direction() }}"
            />

            <x-ui.input
                name="headline[{{ $locale->value }}]"
                :label="__('onboarding.fields.headline')"
                :value="$headlines[$locale->value] ?? null"
                :hint="$loop->first ? __('onboarding.hints.headline') : __('onboarding.hints.second_language')"
                :required="$loop->first"
                maxlength="160"
                lang="{{ $locale->value }}"
                dir="{{ $locale->direction() }}"
            />
        </fieldset>
    @endforeach

    <fieldset class="flex flex-col gap-4" aria-describedby="services-hint">
        <legend class="mb-1 text-sm font-semibold text-stone-900">{{ __('onboarding.fields.services') }}</legend>
        <p id="services-hint" class="-mt-2 text-sm text-stone-500">{{ __('onboarding.hints.services') }}</p>
        <x-ui.error for="services" />

        @for ($row = 0; $row < $maxServices; $row++)
            <div @class(['grid gap-3', 'sm:grid-cols-2' => $bilingual])>
                @foreach ($locales as $locale)
                    <x-ui.input
                        name="services[{{ $row }}][{{ $locale->value }}]"
                        :label="__('onboarding.fields.service', ['number' => $row + 1]).($bilingual ? ' ('.$locale->nativeName().')' : '')"
                        :value="$services[$row][$locale->value] ?? null"
                        maxlength="120"
                        lang="{{ $locale->value }}"
                        dir="{{ $locale->direction() }}"
                    />
                @endforeach
            </div>
        @endfor
    </fieldset>
</div>
