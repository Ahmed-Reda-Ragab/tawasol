{{-- Executive · Social links and footer. --}}
@php
    $links = $site->profile->socialLinks ?? [];
    $showTitle = filled($content['title'] ?? null) && ($links !== [] || $site->preview);
@endphp

<x-sites.section as="footer" :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-14">
    <div class="mx-auto flex max-w-6xl flex-col items-center gap-6 text-center">
        @if ($showTitle)
            <h2 class="font-heading text-2xl font-bold text-primary">{{ $content['title'] }}</h2>
        @endif

        @if ($links !== [])
            <ul class="flex flex-wrap justify-center gap-x-8 gap-y-3">
                @foreach ($links as $link)
                    <li>
                        <a href="{{ $link->url }}" rel="me noopener noreferrer" target="_blank" class="border-b border-accent pb-0.5 text-sm font-semibold text-primary-ink transition hover:text-accent">{{ $link->label }}</a>
                    </li>
                @endforeach
            </ul>
        @elseif ($site->preview)
            <p class="rounded-site border border-dashed border-line p-4 text-sm text-muted">{{ __('site.preview.no_links', [], $site->locale->value) }}</p>
        @endif

        @if (filled($content['note'] ?? null))
            <p class="text-muted">{{ $content['note'] }}</p>
        @endif

        @if (filled($site->profile?->name))
            <p class="mt-4 w-full border-t border-line pt-6 text-xs text-muted">{{ __('site.footer.rights', ['year' => now()->year, 'name' => $site->profile->name], $site->locale->value) }}</p>
        @endif
    </div>
</x-sites.section>
