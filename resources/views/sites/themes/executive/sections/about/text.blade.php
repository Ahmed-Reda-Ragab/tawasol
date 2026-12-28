{{-- Executive · About. A centred statement under a gold ornament. --}}
@php
    $body = $content['body'] ?? null;
    $bio = $site->profile?->bio;
@endphp

@if (filled($body) || filled($bio) || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="border-y border-line bg-surface px-6 py-20 sm:py-24">
        <div class="mx-auto flex max-w-3xl flex-col items-center gap-8 text-center">
            @if (filled($content['title'] ?? null))
                <h2 class="font-heading text-4xl font-bold text-primary">{{ $content['title'] }}</h2>
            @endif

            <div aria-hidden="true" class="flex items-center gap-3 text-accent">
                <span class="h-px w-12 bg-accent"></span>
                <span class="size-2 rotate-45 bg-accent"></span>
                <span class="h-px w-12 bg-accent"></span>
            </div>

            @if (filled($body))
                <x-sites.rich-text :html="$body" class="text-xl text-ink/90" />
            @elseif (filled($bio))
                <p class="text-xl leading-loose whitespace-pre-line text-ink/90">{{ $bio }}</p>
            @else
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_about', [], $site->locale->value) }}</p>
            @endif
        </div>
    </x-sites.section>
@endif
