{{-- vCard · About tab. --}}
@php
    $body = $content['body'] ?? null;
    $bio = $site->profile?->bio;
@endphp

@if (filled($body) || filled($bio) || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="flex flex-col gap-6">
        @if (filled($content['title'] ?? null))
            <h2 class="flex flex-col gap-3 font-heading text-3xl font-extrabold">
                {{ $content['title'] }}
                <span aria-hidden="true" class="h-1 w-12 rounded-full bg-accent"></span>
            </h2>
        @endif

        @if (filled($body))
            <x-sites.rich-text :html="$body" class="text-lg text-ink/85" />
        @elseif (filled($bio))
            <p class="text-lg leading-loose whitespace-pre-line text-ink/85">{{ $bio }}</p>
        @else
            <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_about', [], $site->locale->value) }}</p>
        @endif
    </x-sites.section>
@endif
