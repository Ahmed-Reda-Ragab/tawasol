{{-- Modern · Social links and footer. --}}
@php
    $links = $site->profile->socialLinks ?? [];
    $showTitle = filled($content['title'] ?? null) && ($links !== [] || $site->preview);
@endphp

<x-sites.section as="footer" :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 pt-10 pb-12">
    <div class="mx-auto flex max-w-6xl flex-col items-center gap-8 text-center">
        @if ($showTitle)
            <h2 class="bg-linear-to-r rtl:bg-linear-to-l from-primary to-accent bg-clip-text pb-2 font-heading text-3xl leading-normal font-bold text-transparent sm:text-4xl">{{ $content['title'] }}</h2>
        @endif

        @if ($links !== [])
            <ul class="flex flex-wrap justify-center gap-3">
                @foreach ($links as $link)
                    <li>
                        <a href="{{ $link->url }}" rel="me noopener noreferrer" target="_blank" class="inline-flex rounded-full border border-line bg-surface px-5 py-2.5 text-sm font-medium transition hover:border-primary hover:text-ink">{{ $link->label }}</a>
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
            <p class="w-full border-t border-line pt-8 text-sm text-muted">{{ __('site.footer.rights', ['year' => now()->year, 'name' => $site->profile->name], $site->locale->value) }}</p>
        @endif
    </div>
</x-sites.section>
