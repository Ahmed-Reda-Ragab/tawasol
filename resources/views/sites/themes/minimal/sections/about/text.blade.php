{{-- Minimal · About · text. An empty body shows the live profile bio. --}}
@php
    $body = $content['body'] ?? null;
    $bio = $site->profile?->bio;
@endphp

@if (filled($body) || filled($bio) || $site->preview)
    <section id="{{ $anchor }}" class="bg-stone-50 px-6 py-16 sm:py-20">
        <div class="mx-auto flex max-w-3xl flex-col gap-6">
            @if (filled($content['title'] ?? null))
                <h2 class="text-3xl font-bold text-stone-900">{{ $content['title'] }}</h2>
            @endif

            @if (filled($body))
                <x-sites.rich-text :html="$body" class="text-lg text-stone-700" />
            @elseif (filled($bio))
                <p class="text-lg leading-relaxed whitespace-pre-line text-stone-700">{{ $bio }}</p>
            @else
                <p class="rounded-lg border border-dashed border-stone-300 p-4 text-stone-500">{{ __('site.preview.no_about', [], $site->locale->value) }}</p>
            @endif
        </div>
    </section>
@endif
