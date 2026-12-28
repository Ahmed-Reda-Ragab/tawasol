{{--
    One testimonial (P1-35), from TestimonialsSection::viewData: the quote in a <blockquote>
    and who said it in the <figcaption>, with their photo or the first letter of their name.
    The quote mark is mirrored in RTL; every text is the owner's, so it gets dir="auto".

    <x-sites.testimonial :testimonial="$testimonial" />
--}}
@props([
    'testimonial',
])

<figure {{ $attributes->class('flex h-full flex-col gap-5 rounded-site border border-line bg-surface p-6 sm:p-8') }}>
    <svg class="size-8 shrink-0 text-accent rtl:-scale-x-100" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M10 6.5C6.9 7.4 4.5 10.2 4.5 13.6V18h6v-6h-3.1c.3-1.6 1.6-2.9 3.2-3.4L10 6.5Zm9 0c-3.1.9-5.5 3.7-5.5 7.1V18h6v-6h-3.1c.3-1.6 1.6-2.9 3.2-3.4L19 6.5Z" /></svg>

    <blockquote dir="auto" class="flex-1 text-lg leading-relaxed whitespace-pre-line">{{ $testimonial['quote'] }}</blockquote>

    @if ($testimonial['name'] !== '' || $testimonial['role'] !== '')
        <figcaption class="flex items-center gap-3">
            @if ($testimonial['photo'] !== null)
                <x-sites.image :uuid="$testimonial['photo']" :alt="$testimonial['photo_alt']" sizes="48px" class="size-12 shrink-0 rounded-full object-cover" />
            @elseif ($testimonial['initial'] !== '')
                <span aria-hidden="true" class="flex size-12 shrink-0 items-center justify-center rounded-full bg-primary font-heading text-lg font-bold text-on-primary">{{ $testimonial['initial'] }}</span>
            @endif

            <span class="flex min-w-0 flex-col">
                @if ($testimonial['name'] !== '')
                    <span dir="auto" class="font-semibold">{{ $testimonial['name'] }}</span>
                @endif
                @if ($testimonial['role'] !== '')
                    <span dir="auto" class="text-sm text-muted">{{ $testimonial['role'] }}</span>
                @endif
            </span>
        </figcaption>
    @endif
</figure>
