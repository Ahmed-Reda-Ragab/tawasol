{{-- Modern · About. A large statement on a glass card. --}}
@php
    $body = $content['body'] ?? null;
    $bio = $site->profile?->bio;
@endphp

@if (filled($body) || filled($bio) || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="scroll-mt-24 px-6 py-16 sm:py-24">
        <div class="mx-auto max-w-6xl rounded-site border border-line bg-surface/60 p-8 backdrop-blur sm:p-14">
            @if (filled($content['title'] ?? null))
                <h2 class="inline-flex items-center gap-3 font-heading text-sm font-semibold text-accent">
                    <span class="h-px w-8 bg-linear-to-r from-primary to-accent"></span>
                    {{ $content['title'] }}
                </h2>
            @endif

            <div class="mt-6 max-w-4xl">
                @if (filled($body))
                    <x-sites.rich-text :html="$body" class="text-2xl leading-relaxed text-ink sm:text-3xl" />
                @elseif (filled($bio))
                    <p class="text-2xl leading-relaxed whitespace-pre-line text-ink sm:text-3xl">{{ $bio }}</p>
                @else
                    <p class="rounded-site border border-dashed border-line p-4 text-base text-muted">{{ __('site.preview.no_about', [], $site->locale->value) }}</p>
                @endif
            </div>
        </div>
    </x-sites.section>
@endif
