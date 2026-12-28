{{-- Tawasol's home page (P4-12, brought forward): what the product does, who it is for, the themes, and sign-up. --}}
@php
    $features = [
        'languages' => 'language',
        'themes' => 'swatch',
        'inbox' => 'inbox',
        'alerts' => 'bell',
        'seo' => 'search',
        'booking' => 'calendar',
    ];
    $themes = ['minimal', 'modern', 'executive', 'vcard', 'tech'];
@endphp

<x-layouts::marketing :title="__('welcome.meta.title')" :description="__('welcome.meta.description')">
    {{-- Hero --}}
    <section class="relative overflow-x-clip">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
            <div class="absolute inset-0 bg-[linear-gradient(to_right,#e7e5e4_1px,transparent_1px),linear-gradient(to_bottom,#e7e5e4_1px,transparent_1px)] bg-[size:56px_56px] opacity-60 [mask-image:radial-gradient(ellipse_70%_60%_at_50%_0%,black,transparent)]"></div>
            <div class="absolute -top-32 start-1/4 size-[28rem] rounded-full bg-brand-200/50 blur-3xl"></div>
            <div class="absolute top-40 end-0 size-80 rounded-full bg-amber-100/70 blur-3xl"></div>
        </div>

        <div class="mx-auto grid max-w-6xl items-center gap-16 px-4 pt-14 pb-24 sm:px-6 sm:pt-20 lg:grid-cols-2 lg:gap-12 lg:pt-24 lg:pb-32">
            <div class="flex flex-col items-start gap-7">
                <p class="inline-flex items-center gap-2 rounded-full border border-brand-200 bg-white/80 px-3 py-1 text-sm font-medium text-brand-800 shadow-xs">
                    <x-ui.icon name="sparkles" class="size-4 text-brand-600" />
                    {{ __('welcome.hero.eyebrow') }}
                </p>

                <h1 class="text-4xl leading-tight font-bold tracking-tight text-balance sm:text-5xl lg:text-[3.5rem] lg:leading-[1.15]">
                    {{ __('welcome.hero.title') }}
                    <span class="relative whitespace-nowrap text-brand-700">
                        {{ __('welcome.hero.title_highlight') }}
                        <svg aria-hidden="true" viewBox="0 0 300 12" preserveAspectRatio="none" class="absolute inset-x-0 -bottom-5 h-3 w-full text-brand-300 ltr:-bottom-3"><path d="M2 9c60-6 130-8 296-4" stroke="currentColor" stroke-width="4" fill="none" stroke-linecap="round" /></svg>
                    </span>
                </h1>

                <p class="max-w-xl text-lg leading-relaxed text-pretty text-stone-600">{{ __('welcome.hero.subtitle') }}</p>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('register') }}" class="group inline-flex items-center gap-2 rounded-xl bg-brand-700 px-6 py-3.5 text-base font-semibold text-white shadow-lg shadow-brand-900/20 transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                        {{ __('welcome.hero.cta') }}
                        <x-ui.icon name="arrow-end" class="size-4 transition-transform group-hover:translate-x-0.5 rtl:group-hover:-translate-x-0.5" />
                    </a>
                    <a href="#themes" class="inline-flex items-center gap-2 rounded-xl border border-stone-300 bg-white px-6 py-3.5 text-base font-semibold text-stone-800 transition hover:border-stone-400 hover:bg-stone-50">
                        {{ __('welcome.hero.secondary') }}
                    </a>
                </div>

                <ul class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-stone-600">
                    @foreach (__('welcome.hero.points') as $point)
                        <li class="flex items-center gap-1.5">
                            <x-ui.icon name="check-circle" class="size-5 text-brand-600" />
                            {{ $point }}
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- A website and the request it brought in. Decorative. --}}
            <div class="relative mx-auto w-full max-w-md lg:max-w-lg" aria-hidden="true">
                <div class="absolute -inset-4 -z-10 rounded-[2.5rem] bg-linear-to-br from-brand-100 via-white to-amber-50 blur-xl"></div>

                <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-2xl shadow-stone-900/10">
                    <div class="flex items-center gap-3 border-b border-stone-200 bg-stone-50 px-4 py-3">
                        <div class="flex gap-1.5">
                            <span class="size-2.5 rounded-full bg-red-300"></span>
                            <span class="size-2.5 rounded-full bg-amber-300"></span>
                            <span class="size-2.5 rounded-full bg-emerald-300"></span>
                        </div>
                        <div dir="ltr" class="mx-auto flex items-center gap-1.5 rounded-md bg-white px-3 py-1 text-xs text-stone-500 ring-1 ring-stone-200">
                            <x-ui.icon name="lock" class="size-3" />
                            {{ __('welcome.mock.url') }}
                        </div>
                        <span class="w-10"></span>
                    </div>

                    <div class="flex flex-col gap-6 p-6 pb-24 sm:p-8">
                        <div class="flex items-center gap-4">
                            <span class="flex size-14 items-center justify-center rounded-full bg-brand-50 text-xl font-bold text-brand-700 shadow ring-4 ring-white">{{ mb_substr(__('welcome.mock.name'), 0, 1) }}</span>
                            <div>
                                <p class="text-lg font-bold">{{ __('welcome.mock.name') }}</p>
                                <p class="text-sm text-stone-500">{{ __('welcome.mock.role') }}</p>
                            </div>
                        </div>

                        <ul class="flex flex-col gap-2.5">
                            @foreach (__('welcome.mock.services') as $index => $service)
                                <li class="flex items-center justify-between gap-3 rounded-lg border border-stone-100 bg-stone-50/70 px-3.5 py-2.5 text-sm">
                                    <span class="font-medium">{{ $service }}</span>
                                    <span class="font-semibold text-brand-700">{{ __('welcome.mock.prices')[$index] }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <span class="self-end rounded-full bg-brand-700 px-5 py-2 text-sm font-semibold text-white">{{ __('welcome.mock.cta') }}</span>
                    </div>
                </div>

                <div class="absolute -bottom-10 -start-2 w-64 rounded-xl border border-stone-200 bg-white p-4 shadow-xl shadow-stone-900/10 motion-safe:animate-float sm:-start-10 sm:w-72">
                    <div class="flex items-start gap-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-600 text-white">
                            <x-ui.icon name="bell" class="size-5" />
                        </span>
                        <div class="flex min-w-0 flex-col gap-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold">{{ __('welcome.mock.lead_label') }}</p>
                                <span class="text-xs text-stone-400">{{ __('welcome.mock.lead_time') }}</span>
                            </div>
                            <p class="text-sm text-stone-600">{{ __('welcome.mock.lead_body') }}</p>
                        </div>
                    </div>
                </div>

                <div class="absolute -top-8 -end-3 hidden rounded-xl border border-stone-200 bg-white p-4 shadow-xl shadow-stone-900/10 [animation-delay:-3s] motion-safe:animate-float sm:block lg:-end-8">
                    <p class="text-xs text-stone-500">{{ __('welcome.mock.stat_label') }}</p>
                    <div class="mt-1 flex items-end gap-2">
                        <span class="text-2xl leading-none font-bold">{{ __('welcome.mock.stat_value') }}</span>
                        <span dir="ltr" class="text-xs font-semibold text-emerald-600">{{ __('welcome.mock.stat_change') }}</span>
                    </div>
                    <div dir="ltr" class="mt-3 flex h-8 items-end gap-1">
                        @foreach ([30, 45, 35, 60, 50, 80, 100] as $height)
                            <span @class(['w-2.5 rounded-sm', 'bg-brand-600' => $loop->last, 'bg-brand-200' => ! $loop->last]) style="height: {{ $height }}%"></span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Who it is for --}}
    <section class="border-y border-stone-200 bg-stone-50/70">
        <div class="mx-auto flex max-w-6xl flex-col items-center gap-5 px-4 py-10 sm:px-6">
            <h2 class="text-center text-sm font-medium text-stone-500">{{ __('welcome.audience.title') }}</h2>
            <ul class="flex flex-wrap justify-center gap-2.5">
                @foreach (__('welcome.audience.items') as $profession)
                    <li class="rounded-full border border-stone-200 bg-white px-4 py-1.5 text-sm font-medium text-stone-700 shadow-xs">{{ $profession }}</li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Features --}}
    <section id="features" class="scroll-mt-20">
        <div class="mx-auto flex max-w-6xl flex-col gap-12 px-4 py-20 sm:px-6 lg:py-28">
            <div class="mx-auto flex max-w-2xl flex-col gap-4 text-center">
                <p class="text-sm font-semibold text-brand-700">{{ __('welcome.features.eyebrow') }}</p>
                <h2 class="text-3xl font-bold tracking-tight text-balance sm:text-4xl">{{ __('welcome.features.title') }}</h2>
                <p class="text-lg text-pretty text-stone-600">{{ __('welcome.features.subtitle') }}</p>
            </div>

            <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($features as $key => $icon)
                    <li class="group flex flex-col gap-4 rounded-2xl border border-stone-200 bg-white p-6 transition hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-lg hover:shadow-brand-900/5">
                        <div class="flex items-center justify-between gap-3">
                            <span class="flex size-11 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-100 transition group-hover:bg-brand-700 group-hover:text-white">
                                <x-ui.icon :name="$icon" class="size-6" />
                            </span>
                            @if ($key === 'booking')
                                <x-ui.badge color="amber">{{ __('welcome.features.soon') }}</x-ui.badge>
                            @endif
                        </div>
                        <h3 class="text-lg font-semibold">{{ __("welcome.features.items.{$key}.title") }}</h3>
                        <p class="text-sm leading-relaxed text-stone-600">{{ __("welcome.features.items.{$key}.body") }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Themes --}}
    <section id="themes" class="scroll-mt-20 bg-stone-50">
        <div class="mx-auto flex max-w-6xl flex-col gap-12 px-4 py-20 sm:px-6 lg:py-28">
            <div class="mx-auto flex max-w-2xl flex-col gap-4 text-center">
                <p class="text-sm font-semibold text-brand-700">{{ __('welcome.themes.eyebrow') }}</p>
                <h2 class="text-3xl font-bold tracking-tight text-balance sm:text-4xl">{{ __('welcome.themes.title') }}</h2>
                <p class="text-lg text-pretty text-stone-600">{{ __('welcome.themes.subtitle') }}</p>
            </div>

            <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($themes as $theme)
                    <li class="group flex flex-col overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xs transition hover:-translate-y-1 hover:shadow-xl hover:shadow-stone-900/10">
                        <x-marketing.theme-mock :theme="$theme" class="border-b border-stone-200" />
                        <div class="flex flex-1 flex-col gap-2 p-5">
                            <h3 class="text-base font-semibold">{{ __("themes.{$theme}.name") }}</h3>
                            <p class="text-sm leading-relaxed text-stone-600">{{ __("themes.{$theme}.description") }}</p>
                            <p class="mt-auto pt-2 text-xs font-medium text-brand-700">{{ __('welcome.themes.fits_label') }} {{ __("welcome.themes.fits.{$theme}") }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- How it works --}}
    <section id="how" class="scroll-mt-20">
        <div class="mx-auto flex max-w-6xl flex-col gap-12 px-4 py-20 sm:px-6 lg:py-28">
            <div class="mx-auto flex max-w-2xl flex-col gap-4 text-center">
                <p class="text-sm font-semibold text-brand-700">{{ __('welcome.steps.eyebrow') }}</p>
                <h2 class="text-3xl font-bold tracking-tight text-balance sm:text-4xl">{{ __('welcome.steps.title') }}</h2>
            </div>

            <div class="relative">
                <div aria-hidden="true" class="absolute inset-x-[16%] top-7 hidden border-t-2 border-dashed border-brand-200 md:block"></div>
                <ol class="relative grid gap-10 md:grid-cols-3 md:gap-8">
                @foreach (__('welcome.steps.items') as $step)
                    <li class="relative flex flex-col items-center gap-4 text-center">
                        <span class="flex size-14 items-center justify-center rounded-2xl bg-brand-700 text-xl font-bold text-white shadow-lg shadow-brand-900/20 ring-8 ring-white">{{ $loop->iteration }}</span>
                        <h3 class="text-lg font-semibold">{{ $step['title'] }}</h3>
                        <p class="max-w-xs text-sm leading-relaxed text-stone-600">{{ $step['body'] }}</p>
                    </li>
                @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section id="faq" class="scroll-mt-20 border-t border-stone-200 bg-stone-50">
        <div class="mx-auto flex max-w-3xl flex-col gap-10 px-4 py-20 sm:px-6 lg:py-28">
            <div class="flex flex-col gap-4 text-center">
                <p class="text-sm font-semibold text-brand-700">{{ __('welcome.faq.eyebrow') }}</p>
                <h2 class="text-3xl font-bold tracking-tight text-balance sm:text-4xl">{{ __('welcome.faq.title') }}</h2>
            </div>

            <div class="flex flex-col gap-3">
                @foreach (__('welcome.faq.items') as $item)
                    <details class="group rounded-xl border border-stone-200 bg-white px-5 open:shadow-sm [&_summary::-webkit-details-marker]:hidden">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 py-4 font-semibold">
                            {{ $item['q'] }}
                            <x-ui.icon name="chevron-down" class="size-5 text-stone-400 transition-transform group-open:rotate-180" />
                        </summary>
                        <p class="pb-5 text-sm leading-relaxed text-stone-600">{{ $item['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Call to action --}}
    <section class="px-4 py-20 sm:px-6">
        <div class="relative mx-auto flex max-w-5xl flex-col items-center gap-6 overflow-hidden rounded-3xl bg-brand-800 px-6 py-16 text-center text-white shadow-2xl shadow-brand-900/30 sm:px-12">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0">
                <div class="absolute -top-24 -start-24 size-72 rounded-full bg-brand-600/50 blur-3xl"></div>
                <div class="absolute -bottom-24 -end-16 size-72 rounded-full bg-amber-400/20 blur-3xl"></div>
            </div>
            <h2 class="relative text-3xl font-bold tracking-tight text-balance sm:text-4xl">{{ __('welcome.cta.title') }}</h2>
            <p class="relative max-w-xl text-lg text-brand-100">{{ __('welcome.cta.body') }}</p>
            <div class="relative flex flex-col items-center gap-4">
                <a href="{{ route('register') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-7 py-3.5 text-base font-semibold text-brand-800 shadow-lg transition hover:bg-brand-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    {{ __('welcome.cta.button') }}
                    <x-ui.icon name="arrow-end" class="size-4" />
                </a>
                <a href="{{ route('login') }}" class="text-sm font-medium text-brand-100 underline-offset-4 hover:text-white hover:underline">{{ __('welcome.cta.login') }}</a>
            </div>
        </div>
    </section>
</x-layouts::marketing>
