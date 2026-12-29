{{--
    A legal page (P4-11): the "draft, pending legal review" note while config legal.reviewed is
    off, the text rendered from Markdown with its [[placeholders]] highlighted, and the other
    legal pages. Content\Http\Controllers\LegalPageController.
--}}
<x-layouts::marketing :title="$page->title" :description="$page->summary">
    <div class="mx-auto flex max-w-3xl flex-col gap-8 px-4 py-12 sm:px-6 lg:py-16">
        <header class="flex flex-col gap-3">
            <p class="text-sm font-semibold text-brand-700">{{ __('legal.label') }}</p>
            <h1 class="text-3xl font-bold tracking-tight text-balance sm:text-4xl">{{ $page->title }}</h1>
            <p class="text-lg text-pretty text-stone-600">{{ $page->summary }}</p>
            <p class="text-sm text-stone-500">{{ __('legal.version', ['version' => config('legal.version')]) }}</p>
        </header>

        @unless ($reviewed)
            <div role="note" data-legal-draft class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <x-ui.icon name="warning" class="mt-0.5 size-5 shrink-0 text-amber-600" />
                <div class="flex flex-col gap-1">
                    <p class="font-semibold">{{ __('legal.draft.title') }}</p>
                    <p>{{ __('legal.draft.body') }}</p>
                </div>
            </div>
        @endunless

        <x-ui.prose :html="$page->html" />

        <aside class="flex flex-col gap-3 border-t border-stone-200 pt-6 text-sm text-stone-600">
            <h2 class="font-semibold text-stone-900">{{ __('legal.other_documents') }}</h2>
            <ul class="flex flex-wrap gap-x-5 gap-y-2">
                @foreach ($documents as $document)
                    @continue($document === $current)
                    <li><a href="{{ route('legal.show', $document) }}" class="font-medium text-brand-700 hover:underline">{{ __('legal.documents.'.$document) }}</a></li>
                @endforeach
            </ul>
        </aside>
    </div>
</x-layouts::marketing>
