{{-- Help article cards: title and summary, linking to the article. $articles (list<ContentPage>). --}}
<ul class="grid gap-4 sm:grid-cols-2">
    @foreach ($articles as $article)
        <li>
            <a href="{{ route('help.show', $article->slug) }}" class="flex h-full flex-col gap-1.5 rounded-xl border border-stone-200 bg-white p-5 transition hover:border-brand-200 hover:shadow-md hover:shadow-brand-900/5 focus-visible:outline-2 focus-visible:outline-brand-600">
                <span class="font-semibold text-stone-900">{{ $article->title }}</span>
                <span class="text-sm text-stone-600">{{ $article->summary }}</span>
            </a>
        </li>
    @endforeach
</ul>
