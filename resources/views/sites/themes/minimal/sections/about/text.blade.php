{{-- Minimal · About. An empty body shows the live profile bio; the checklist and button follow it when filled. --}}
@php
    $body = $content['body'] ?? null;
    $bio = $site->profile?->bio;
@endphp

@if (filled($body) || filled($bio) || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="scroll-mt-16 px-6 py-16 sm:py-20">
        <div class="mx-auto grid max-w-5xl gap-6 border-t border-line pt-12 md:grid-cols-12 md:gap-10">
            @if (filled($content['title'] ?? null))
                <h2 class="font-heading text-sm font-semibold text-primary-ink md:col-span-4">{{ $content['title'] }}</h2>
            @endif

            <div class="flex flex-col gap-8 md:col-span-8">
                @if (filled($body))
                    <x-sites.rich-text :html="$body" class="text-xl text-ink" />
                @elseif (filled($bio))
                    <p class="text-xl leading-relaxed whitespace-pre-line text-ink">{{ $bio }}</p>
                @else
                    <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_about', [], $site->locale->value) }}</p>
                @endif

                @include('sites.partials.checklist', ['items' => $checklist ?? [], 'listClass' => 'grid gap-3 text-ink sm:grid-cols-2', 'iconClass' => 'mt-0.5 size-5 text-primary-ink'])

                @if ((filled($content['button_label'] ?? null) && filled($content['button_url'] ?? null)) || ($cv ?? null))
                    <div class="flex flex-wrap items-center gap-3">
                        @if (filled($content['button_label'] ?? null) && filled($content['button_url'] ?? null))
                            <x-sites.link :href="$content['button_url']" dir="auto" class="site-button-secondary inline-flex items-center rounded-full border border-line px-6 py-2.5 text-sm font-semibold transition hover:border-primary hover:text-primary-ink">{{ $content['button_label'] }}</x-sites.link>
                        @endif
                        <x-sites.cv-button :cv="$cv ?? null" class="site-button-secondary inline-flex items-center gap-2 rounded-full border border-line px-6 py-2.5 text-sm font-semibold transition hover:border-primary hover:text-primary-ink" />
                    </div>
                @endif
            </div>
        </div>
    </x-sites.section>
@endif
