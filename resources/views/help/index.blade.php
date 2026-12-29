{{--
    The help center (P4-12): a search over titles and summaries, the categories as filters, and
    the articles by category, or the search results. Content\Http\Controllers\HelpArticleController.
    $query (string), $category (string|null), $categories (list<string>), $results (list<ContentPage>|null),
    $groups (array<string, list<ContentPage>>).
--}}
<x-layouts::marketing :title="__('help.title')" :description="__('help.description')">
    <div class="mx-auto flex max-w-5xl flex-col gap-10 px-4 py-12 sm:px-6 lg:py-16">
        <header class="flex flex-col items-center gap-4 text-center">
            <h1 class="text-3xl font-bold tracking-tight text-balance sm:text-4xl">{{ __('help.title') }}</h1>
            <p class="max-w-2xl text-lg text-pretty text-stone-600">{{ __('help.intro') }}</p>

            <form method="GET" action="{{ route('help.index') }}" role="search" class="flex w-full max-w-xl items-center gap-2">
                <label for="help-search" class="sr-only">{{ __('help.search.label') }}</label>
                <input
                    id="help-search"
                    type="search"
                    name="q"
                    value="{{ $query }}"
                    maxlength="100"
                    dir="auto"
                    placeholder="{{ __('help.search.placeholder') }}"
                    class="block w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-base shadow-xs outline-none focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15"
                >
                <x-ui.button type="submit" icon="search">{{ __('help.search.submit') }}</x-ui.button>
            </form>
        </header>

        <nav aria-label="{{ __('help.categories_label') }}" class="flex flex-wrap justify-center gap-2">
            <a href="{{ route('help.index') }}" @class(['rounded-full border px-4 py-1.5 text-sm font-medium', 'border-brand-600 bg-brand-50 text-brand-800' => $category === null && $results === null, 'border-stone-200 bg-white text-stone-700 hover:border-stone-300' => $category !== null || $results !== null]) @if ($category === null && $results === null) aria-current="page" @endif>{{ __('help.all') }}</a>
            @foreach ($categories as $key)
                <a href="{{ route('help.index', ['category' => $key]) }}" @class(['rounded-full border px-4 py-1.5 text-sm font-medium', 'border-brand-600 bg-brand-50 text-brand-800' => $category === $key, 'border-stone-200 bg-white text-stone-700 hover:border-stone-300' => $category !== $key]) @if ($category === $key) aria-current="page" @endif>{{ __('help.categories.'.$key) }}</a>
            @endforeach
        </nav>

        @if ($results !== null)
            <section aria-labelledby="help-results" class="flex flex-col gap-4" data-help-results>
                <h2 id="help-results" class="text-lg font-semibold">{{ trans_choice('help.search.results', count($results), ['count' => count($results), 'query' => $query]) }}</h2>
                @if ($results === [])
                    <p class="text-stone-600">{{ __('help.search.empty') }}</p>
                @else
                    @include('help.partials.list', ['articles' => $results])
                @endif
            </section>
        @else
            @foreach ($groups as $key => $articles)
                <section aria-labelledby="help-{{ $key }}" class="flex flex-col gap-4" data-help-category="{{ $key }}">
                    <h2 id="help-{{ $key }}" class="text-lg font-semibold">{{ __('help.categories.'.$key) }}</h2>
                    @include('help.partials.list', ['articles' => $articles])
                </section>
            @endforeach
        @endif

        <p class="text-center text-sm text-stone-600">{{ __('help.contact', ['email' => config('legal.contact_email')]) }}</p>
    </div>
</x-layouts::marketing>
