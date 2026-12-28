{{-- Minimal · About. An empty body shows the live profile bio. --}}
@php
    $body = $content['body'] ?? null;
    $bio = $site->profile?->bio;
@endphp

@if (filled($body) || filled($bio) || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="scroll-mt-16 px-6 py-16 sm:py-20">
        <div class="mx-auto grid max-w-5xl gap-6 border-t border-line pt-12 md:grid-cols-12 md:gap-10">
            @if (filled($content['title'] ?? null))
                <h2 class="font-heading text-sm font-semibold text-primary md:col-span-4">{{ $content['title'] }}</h2>
            @endif

            <div class="md:col-span-8">
                @if (filled($body))
                    <x-sites.rich-text :html="$body" class="text-xl text-ink/90" />
                @elseif (filled($bio))
                    <p class="text-xl leading-relaxed whitespace-pre-line text-ink/90">{{ $bio }}</p>
                @else
                    <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_about', [], $site->locale->value) }}</p>
                @endif
            </div>
        </div>
    </x-sites.section>
@endif
