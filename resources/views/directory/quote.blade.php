{{--
    "Request a quote" (QuoteRequestController): first the field and governorate, then the
    professionals to ask and the request. $categories and $governorates (key => name), $category and
    $governorate (key or null), $cards (list<ListingCard>), $maxChoices, $protection (FormProtection
    inputs), $sentTo (names, right after sending). Alpine only repeats the chosen names beside the
    consent and stops a fourth choice; the server checks everything without it.
--}}
<x-layouts::marketing :title="__('directory.quote.title')" :description="__('directory.quote.intro', ['max' => $maxChoices])" noindex>
    <div class="mx-auto flex max-w-3xl flex-col gap-8 px-4 py-12 sm:px-6 lg:py-16">
        <header class="flex flex-col gap-3">
            <h1 class="text-3xl font-bold tracking-tight text-balance">{{ __('directory.quote.title') }}</h1>
            <p class="text-lg text-pretty text-stone-600">{{ __('directory.quote.intro', ['max' => $maxChoices]) }}</p>
        </header>

        @if ($sentTo !== [])
            <div role="status" class="flex flex-col gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-emerald-900" data-quote="sent">
                <p class="font-semibold">{{ __('directory.quote.sent') }}</p>
                <ul class="list-inside list-disc text-sm">
                    @foreach ($sentTo as $name)
                        <li><bdi>{{ $name }}</bdi></li>
                    @endforeach
                </ul>
                <p class="text-sm">{{ __('directory.quote.sent_next') }}</p>
            </div>
        @endif

        @if ($categories === [])
            <x-ui.empty-state icon="search" :title="__('directory.quote.none_title')" :description="__('directory.quote.none_body')">
                <x-ui.button :href="route('explore.index')" variant="secondary">{{ __('directory.listing.open') }}</x-ui.button>
            </x-ui.empty-state>
        @else
            <form method="GET" action="{{ route('explore.quote.create') }}" class="grid items-end gap-4 rounded-2xl border border-stone-200 bg-stone-50 p-5 sm:grid-cols-[1fr_1fr_auto]">
                <x-ui.select name="category" id="quote-category" :label="__('directory.fields.category')" :options="$categories" :value="$category" :placeholder="__('directory.choose')" required />
                <x-ui.select name="governorate" id="quote-governorate" :label="__('directory.fields.governorate')" :options="$governorates" :value="$governorate" :placeholder="__('directory.search.all_governorates')" />
                <x-ui.button type="submit" variant="secondary">{{ __('directory.quote.show') }}</x-ui.button>
            </form>
        @endif

        @if ($category !== null && $cards === [])
            <p class="text-stone-700">{{ __('directory.quote.nobody') }}</p>
        @elseif ($category !== null)
            <form
                method="POST"
                action="{{ route('explore.quote.store') }}"
                class="flex flex-col gap-6"
                x-data="{ chosen: @js(array_values((array) old('professionals', []))), names: @js(collect($cards)->mapWithKeys(static fn ($card): array => [$card->listingId => $card->name])->all()) }"
                data-quote="form"
            >
                @csrf
                <input type="hidden" name="category" value="{{ $category }}">
                <input type="hidden" name="governorate" value="{{ $governorate }}">
                <input type="hidden" name="{{ $protection['token_name'] }}" value="{{ $protection['token'] }}">
                <div aria-hidden="true" class="absolute -start-[9999px] size-px overflow-hidden">
                    <label for="quote-{{ $protection['honeypot'] }}">{{ __('abuse.form.leave_empty') }}</label>
                    <input type="text" name="{{ $protection['honeypot'] }}" id="quote-{{ $protection['honeypot'] }}" value="" tabindex="-1" autocomplete="off">
                </div>

                <x-ui.error for="form" />

                <fieldset class="flex flex-col gap-3">
                    <legend class="mb-3 text-lg font-semibold">{{ __('directory.quote.choose', ['max' => $maxChoices]) }}</legend>
                    <ul class="grid gap-3 sm:grid-cols-2">
                        @foreach ($cards as $card)
                            <li>
                                <label class="flex h-full cursor-pointer items-start gap-3 rounded-xl border border-stone-200 bg-white p-4 has-checked:border-brand-600 has-checked:bg-brand-50 has-disabled:cursor-not-allowed has-disabled:opacity-60">
                                    <input
                                        type="checkbox"
                                        name="professionals[]"
                                        value="{{ $card->listingId }}"
                                        x-model="chosen"
                                        x-bind:disabled="chosen.length >= {{ $maxChoices }} && ! chosen.includes($el.value)"
                                        @checked(in_array($card->listingId, (array) old('professionals', []), true))
                                        class="mt-1 size-4 shrink-0 accent-brand-600"
                                    >
                                    <span class="flex min-w-0 flex-col gap-1 text-sm">
                                        <span class="font-semibold text-stone-900" dir="auto">{{ $card->name }}</span>
                                        @if ($card->headline)
                                            <span class="line-clamp-2 text-stone-600" dir="auto">{{ $card->headline }}</span>
                                        @endif
                                        <a href="{{ $card->url }}" target="_blank" rel="noopener" class="font-medium text-brand-700 hover:underline" aria-label="{{ __('directory.card.visit', ['name' => $card->name]) }}">{{ __('directory.card.open') }}</a>
                                    </span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                    <x-ui.error for="professionals" />
                </fieldset>

                <x-ui.textarea name="details" :label="__('directory.quote.details')" :hint="__('directory.quote.details_hint')" rows="5" minlength="20" maxlength="2000" dir="auto" required />
                <x-ui.input name="budget" :label="__('directory.quote.budget')" maxlength="100" dir="auto" />

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <x-ui.input name="name" :label="__('forms.fields.name')" autocomplete="name" maxlength="100" dir="auto" required />
                    </div>
                    <x-ui.input name="phone" type="tel" :label="__('forms.fields.phone')" :hint="__('directory.quote.reach')" autocomplete="tel" inputmode="tel" maxlength="30" dir="ltr" />
                    <x-ui.input name="email" type="email" :label="__('forms.fields.email')" autocomplete="email" maxlength="255" dir="ltr" />
                </div>

                <div class="flex flex-col gap-2 rounded-xl border border-stone-200 p-4">
                    <x-ui.checkbox name="consent" :label="__('directory.quote.consent')" required />
                    <ul class="ms-7 list-inside list-disc text-sm font-medium text-stone-900" x-show="chosen.length > 0" x-cloak data-quote="names">
                        <template x-for="id in chosen" x-bind:key="id"><li><bdi x-text="names[id]"></bdi></li></template>
                    </ul>
                    <x-ui.error for="consent" />
                </div>

                @if ($protection['site_key'] !== null)
                    <div class="cf-turnstile" data-sitekey="{{ $protection['site_key'] }}" data-language="{{ app()->getLocale() }}" data-response-field-name="{{ $protection['response_name'] }}"></div>
                    <script src="{{ $protection['script'] }}" async defer></script>
                @endif

                <x-ui.button type="submit" class="self-start">{{ __('directory.quote.submit') }}</x-ui.button>
                <p class="text-xs text-stone-600">{{ __('directory.quote.note') }} <a href="{{ route('legal.show', 'privacy') }}" class="underline">{{ __('directory.quote.privacy') }}</a></p>
            </form>
        @endif
    </div>
</x-layouts::marketing>
