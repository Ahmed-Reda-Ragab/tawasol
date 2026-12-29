{{--
    Long text rendered from Markdown (help articles, legal pages): headings, paragraphs, lists,
    links and highlighted [[placeholders]] (mark[data-placeholder]), with logical spacing only.
    <x-ui.prose :html="$page->html" />  The HTML must already be safe (MarkdownPages strips raw HTML).
--}}
@props(['html'])

<div {{ $attributes->class([
    'flex flex-col gap-4 text-base leading-relaxed text-stone-700',
    '[&_h2]:mt-6 [&_h2]:text-xl [&_h2]:font-semibold [&_h2]:text-stone-900',
    '[&_h3]:mt-3 [&_h3]:text-lg [&_h3]:font-semibold [&_h3]:text-stone-900',
    '[&_ul]:flex [&_ul]:list-disc [&_ul]:flex-col [&_ul]:gap-1.5 [&_ul]:ps-6',
    '[&_ol]:flex [&_ol]:list-decimal [&_ol]:flex-col [&_ol]:gap-1.5 [&_ol]:ps-6',
    '[&_a]:font-medium [&_a]:text-brand-700 [&_a]:underline [&_a]:underline-offset-2 [&_a:hover]:text-brand-800',
    '[&_strong]:font-semibold [&_strong]:text-stone-900',
    '[&_mark]:rounded [&_mark]:bg-amber-100 [&_mark]:px-1 [&_mark]:text-amber-900',
]) }}>
    {!! $html !!}
</div>
