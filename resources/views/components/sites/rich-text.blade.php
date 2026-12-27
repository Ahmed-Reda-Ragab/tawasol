{{--
    Stored rich text on a website. It was purified on save; it is purified again here
    so content saved before an allowlist change can never print unsafe HTML (plan §5.7).
--}}
@props([
    'html',
])

<div {{ $attributes->class('flex flex-col gap-3 leading-relaxed [&_a]:underline [&_h3]:text-lg [&_h3]:font-semibold [&_h4]:font-semibold [&_ol]:list-decimal [&_ol]:ps-6 [&_ul]:list-disc [&_ul]:ps-6 [&_blockquote]:border-s-4 [&_blockquote]:border-stone-300 [&_blockquote]:ps-4') }}>
    {!! \Stevebauman\Purify\Facades\Purify::clean((string) $html) !!}
</div>
