{{--
    Shared · About, for every theme without its own (plan §5.6). Styled with the theme tokens only.
    An empty body shows the live profile bio; with neither, the section is left out except in the preview.
--}}
@php
    $body = $content['body'] ?? null;
    $bio = $site->profile?->bio;
@endphp

@if (filled($body) || filled($bio) || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-3xl flex-col gap-6">
            @if (filled($content['title'] ?? null))
                <h2 class="flex flex-col gap-3 font-heading text-3xl font-bold text-balance sm:text-4xl">
                    {{ $content['title'] }}
                    <span aria-hidden="true" class="h-1 w-12 rounded-site bg-accent"></span>
                </h2>
            @endif

            @if (filled($body))
                <x-sites.rich-text :html="$body" class="text-lg text-ink" />
            @elseif (filled($bio))
                <p class="text-lg leading-relaxed whitespace-pre-line">{{ $bio }}</p>
            @else
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_about', [], $site->locale->value) }}</p>
            @endif
        </div>
    </x-sites.section>
@endif
