{{--
    One help article (P4-12) and the others of its category. Content\Http\Controllers\HelpArticleController.
    $page (ContentPage), $related (list<ContentPage>).
--}}
<x-layouts::marketing :title="$page->title" :description="$page->summary">
    <div class="mx-auto flex max-w-3xl flex-col gap-8 px-4 py-12 sm:px-6 lg:py-16">
        <nav aria-label="{{ __('ui.breadcrumbs') }}" class="text-sm text-stone-500">
            <ol class="flex flex-wrap items-center gap-2">
                <li><a href="{{ route('help.index') }}" class="hover:text-stone-900">{{ __('help.title') }}</a></li>
                <li aria-hidden="true"><x-ui.icon name="chevron-end" class="size-4" /></li>
                <li><a href="{{ route('help.index', ['category' => $page->meta('category')]) }}" class="hover:text-stone-900">{{ __('help.categories.'.$page->meta('category')) }}</a></li>
            </ol>
        </nav>

        <header class="flex flex-col gap-3">
            <h1 class="text-3xl font-bold tracking-tight text-balance sm:text-4xl">{{ $page->title }}</h1>
            <p class="text-lg text-pretty text-stone-600">{{ $page->summary }}</p>
        </header>

        <x-ui.prose :html="$page->html" data-help-article="{{ $page->slug }}" />

        @if ($related !== [])
            <aside aria-labelledby="help-related" class="flex flex-col gap-4 border-t border-stone-200 pt-6">
                <h2 id="help-related" class="text-lg font-semibold">{{ __('help.related') }}</h2>
                @include('help.partials.list', ['articles' => $related])
            </aside>
        @endif

        <p class="text-sm text-stone-600">
            <a href="{{ route('help.index') }}" class="font-medium text-brand-700 hover:underline">{{ __('help.back') }}</a>
        </p>
    </div>
</x-layouts::marketing>
