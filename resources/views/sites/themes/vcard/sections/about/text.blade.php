{{-- vCard · About tab. The checklist and button follow the text when filled. --}}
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
            <x-sites.rich-text :html="$body" class="text-lg text-ink" />
        @elseif (filled($bio))
            <p class="text-lg leading-loose whitespace-pre-line text-ink">{{ $bio }}</p>
        @else
            <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_about', [], $site->locale->value) }}</p>
        @endif

        @include('sites.partials.checklist', ['items' => $checklist ?? [], 'listClass' => 'grid gap-3 rounded-site bg-page p-6 text-ink sm:grid-cols-2', 'iconClass' => 'mt-0.5 size-5 text-primary-ink'])

        @if ((filled($content['button_label'] ?? null) && filled($content['button_url'] ?? null)) || ($cv ?? null))
            <div class="flex flex-wrap items-center gap-3">
                @if (filled($content['button_label'] ?? null) && filled($content['button_url'] ?? null))
                    <x-sites.link :href="$content['button_url']" dir="auto" class="site-button inline-flex rounded-full bg-primary px-6 py-3 text-sm font-bold text-on-primary shadow-md shadow-primary/30 transition hover:opacity-90">{{ $content['button_label'] }}</x-sites.link>
                @endif
                <x-sites.cv-button :cv="$cv ?? null" class="site-button-secondary inline-flex items-center gap-2 rounded-full border border-line px-6 py-3 text-sm font-bold transition hover:border-primary hover:text-primary-ink" />
            </div>
        @endif
    </x-sites.section>
@endif
