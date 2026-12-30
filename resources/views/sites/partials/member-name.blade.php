{{--
    A team member's name (P2-19), linked to their profile or website when they have one. A link
    to another website opens in a new tab with rel="noopener" and says so to screen readers.

    $member (from TeamSection::viewData), $locale, $class (the heading's classes).
--}}
<h3 class="{{ $class }}">
    @if ($member['link'] !== null)
        <a
            href="{{ $member['link'] }}"
            @if ($member['external']) target="_blank" rel="noopener" @endif
            class="inline-flex items-center gap-1.5 rounded-site underline-offset-4 hover:text-primary-ink hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
        >
            <span dir="auto">{{ $member['name'] }}</span>
            @if ($member['external'])
                <span class="sr-only">{{ __('site.new_tab', [], $locale) }}</span>
                <svg class="size-4 shrink-0 rtl:-scale-x-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" /></svg>
            @endif
        </a>
    @else
        <span dir="auto">{{ $member['name'] }}</span>
    @endif
</h3>
