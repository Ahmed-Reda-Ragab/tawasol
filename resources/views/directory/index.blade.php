{{--
    The professionals directory (Directory\Http\Controllers\ExploreController): search and
    filters, the professionals as cards, then links to every field and its governorates.
    $cards (list<ListingCard>), $listings (paginator), $categories, $governorates (key => name),
    $counts, $category, $governorate (key or null), $search, $online, $noindex, $takesQuotes.
--}}
@php
    $format = \App\Support\Localization\LocalizedFormatter::current();
    $names = ['category' => $category ? $categories[$category] : '', 'governorate' => $governorate ? $governorates[$governorate] : ''];
    $level = $governorate ? '_place' : ($category ? '_in' : '');
    $heading = __('directory.heading'.$level, $names);
    $places = $category ? ($counts[$category]['governorates'] ?? []) : [];
    $filtered = $search !== '' || $online;
@endphp

<x-layouts::marketing :title="$category ? $heading : __('directory.title')" :description="__('directory.description'.$level, $names)" :noindex="$noindex">
    <div class="mx-auto flex max-w-6xl flex-col gap-10 px-4 py-12 sm:px-6 lg:py-16">
        <header class="flex flex-col items-center gap-4 text-center">
            <h1 class="text-3xl font-bold tracking-tight text-balance sm:text-4xl">{{ $heading }}</h1>
            <p class="max-w-2xl text-lg text-pretty text-stone-600">{{ __('directory.intro') }}</p>
        </header>

        <form method="GET" action="{{ route('explore.index') }}" role="search" class="grid items-end gap-4 rounded-2xl border border-stone-200 bg-stone-50 p-5 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_auto]">
            <x-ui.input name="q" type="search" :label="__('directory.search.label')" :value="$search" :placeholder="__('directory.search.placeholder')" maxlength="100" dir="auto" autocomplete="off" />
            <x-ui.select name="category" :label="__('directory.search.category')" :options="$categories" :value="$category" :placeholder="__('directory.search.all_categories')" />
            <x-ui.select name="governorate" :label="__('directory.search.governorate')" :options="$governorates" :value="$governorate" :placeholder="__('directory.search.all_governorates')" />
            <x-ui.button type="submit" icon="search">{{ __('directory.search.submit') }}</x-ui.button>
            <div class="sm:col-span-2 lg:col-span-4">
                <x-ui.checkbox name="online" :label="__('directory.search.online')" :checked="$online" />
            </div>
        </form>

        @if ($takesQuotes)
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-brand-200 bg-brand-50 p-5" data-directory-quote>
                <p class="font-medium text-stone-900">{{ __('directory.quote.banner') }}</p>
                <x-ui.button :href="route('explore.quote.create', array_filter(['category' => $category, 'governorate' => $governorate]))">{{ __('directory.quote.title') }}</x-ui.button>
            </div>
        @endif

        <section aria-labelledby="directory-results" class="flex flex-col gap-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="directory-results" class="text-lg font-semibold">{{ trans_choice('directory.results', $listings->total(), ['count' => $format->number($listings->total())]) }}</h2>
                @if ($filtered)
                    <a href="{{ route('explore.index', array_filter(['category' => $category, 'governorate' => $governorate])) }}" class="text-sm font-medium text-brand-700 hover:underline">{{ __('directory.search.clear') }}</a>
                @endif
            </div>

            @if ($cards === [])
                <x-ui.empty-state icon="search" :title="__('directory.empty.title')" :description="__('directory.empty.body')">
                    @guest
                        <x-ui.button :href="route('register')" variant="secondary">{{ __('directory.empty.cta') }}</x-ui.button>
                    @endguest
                </x-ui.empty-state>
            @else
                <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3" data-directory-results>
                    @foreach ($cards as $card)
                        <li class="relative flex flex-col gap-4 rounded-2xl border border-stone-200 bg-white p-5 shadow-xs transition hover:border-brand-300 hover:shadow-md">
                            <div class="flex items-center gap-4">
                                @if ($card->photoUrl)
                                    <img src="{{ $card->photoUrl }}" alt="" width="64" height="64" loading="lazy" class="size-16 shrink-0 rounded-full object-cover">
                                @else
                                    <span aria-hidden="true" class="flex size-16 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xl font-bold text-brand-800">{{ $card->initial() }}</span>
                                @endif
                                <div class="flex min-w-0 flex-col gap-1">
                                    <h3 class="font-semibold text-stone-900" dir="auto">{{ $card->name }}</h3>
                                    @if ($card->headline)
                                        <p class="line-clamp-2 text-sm text-stone-600" dir="auto">{{ $card->headline }}</p>
                                    @endif
                                </div>
                            </div>
                            <ul class="flex flex-wrap gap-2 text-xs text-stone-700">
                                <li class="rounded-full bg-stone-100 px-2.5 py-1">{{ $categories[$card->category] ?? $card->category }}</li>
                                @if ($card->governorate)
                                    <li class="flex items-center gap-1 rounded-full bg-stone-100 px-2.5 py-1"><x-ui.icon name="map-pin" class="size-3.5" />{{ $governorates[$card->governorate] ?? $card->governorate }}</li>
                                @endif
                                @if ($card->reviewsCount > 0)
                                    <li class="rounded-full bg-amber-50 px-2.5 py-1 text-amber-900">{{ trans_choice('directory.card.reviews', $card->reviewsCount, ['count' => $format->number($card->reviewsCount)]) }}</li>
                                @endif
                                @if ($card->worksOnline)
                                    <li class="flex items-center gap-1 rounded-full bg-stone-100 px-2.5 py-1"><x-ui.icon name="globe" class="size-3.5" />{{ __('directory.card.online') }}</li>
                                @endif
                            </ul>
                            <a href="{{ $card->url }}" aria-label="{{ __('directory.card.visit', ['name' => $card->name]) }}" class="mt-auto inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 after:absolute after:inset-0 after:rounded-2xl focus-visible:after:outline-2 focus-visible:after:outline-brand-600">
                                {{ __('directory.card.open') }}
                                <x-ui.icon name="arrow-end" class="size-4" />
                            </a>
                        </li>
                    @endforeach
                </ul>

                {{ $listings->links() }}
            @endif
        </section>

        @if ($places !== [])
            <nav aria-labelledby="directory-places" class="flex flex-col gap-4">
                <h2 id="directory-places" class="text-lg font-semibold">{{ __('directory.places') }}</h2>
                <ul class="flex flex-wrap gap-2">
                    @foreach ($places as $key => $count)
                        <li><a href="{{ route('explore.index', ['category' => $category, 'governorate' => $key]) }}" @if ($key === $governorate) aria-current="page" @endif @class(['inline-flex rounded-full border px-4 py-1.5 text-sm font-medium', 'border-brand-600 bg-brand-50 text-brand-800' => $key === $governorate, 'border-stone-200 bg-white text-stone-700 hover:border-stone-300' => $key !== $governorate])>{{ $governorates[$key] ?? $key }} ({{ $format->number($count) }})</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <nav aria-labelledby="directory-categories" class="flex flex-col gap-4">
            <h2 id="directory-categories" class="text-lg font-semibold">{{ __('directory.browse') }}</h2>
            <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($categories as $key => $name)
                    <li><a href="{{ route('explore.index', ['category' => $key]) }}" @if ($key === $category) aria-current="page" @endif @class(['flex items-center justify-between gap-3 rounded-xl border px-4 py-3 text-sm font-medium', 'border-brand-600 bg-brand-50 text-brand-800' => $key === $category, 'border-stone-200 bg-white text-stone-800 hover:border-stone-300' => $key !== $category])>{{ $name }}<span class="text-stone-600">{{ $format->number($counts[$key]['total'] ?? 0) }}</span></a></li>
                @endforeach
            </ul>
        </nav>

        <p class="text-center text-sm text-stone-600">{{ __('directory.note') }}</p>
    </div>
</x-layouts::marketing>
