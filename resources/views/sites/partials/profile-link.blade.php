{{--
    A link from a profile section to another website (P2-04): a project's page or a
    certification's credential. Printed only for a web address, so a stored value that is
    not one never becomes a link. It opens in a new tab with rel="noopener" and says so;
    the item's name is added for screen readers, so every link names its item.

    $url (or null), $label, $name (the item's name), $locale.
--}}
@if (is_string($url) && preg_match('#^https?://#i', $url) === 1)
    <a
        href="{{ $url }}"
        target="_blank"
        rel="noopener"
        class="mt-auto inline-flex items-center gap-1.5 self-start rounded-site text-sm font-semibold text-primary-ink hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
    >
        {{ $label }}
        <span class="sr-only">: {{ $name }} {{ __('site.new_tab', [], $locale) }}</span>
        <svg class="size-4 rtl:-scale-x-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" /></svg>
    </a>
@endif
