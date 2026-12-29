{{--
    Links to Tawasol's legal pages (P4-11), for the footers of the marketing pages, the auth
    pages and the dashboard. $class: the list's classes. $heading: print the "Legal" title.
--}}
<nav aria-label="{{ __('legal.label') }}" class="{{ $class ?? 'flex flex-wrap gap-x-4 gap-y-1' }}" data-legal-links>
    @if ($heading ?? false)
        <p class="font-semibold text-stone-900">{{ __('legal.label') }}</p>
    @endif
    @foreach (['terms', 'privacy', 'acceptable-use', 'data-processing'] as $document)
        <a href="{{ route('legal.show', $document) }}" class="hover:text-stone-900 hover:underline">{{ __('legal.documents.'.$document) }}</a>
    @endforeach
</nav>
