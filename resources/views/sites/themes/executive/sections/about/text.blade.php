{{-- Executive · About. A centred statement under a gold ornament; the checklist and button follow it when filled. --}}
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
                <x-sites.rich-text :html="$body" class="text-xl text-ink" />
            @elseif (filled($bio))
                <p class="text-xl leading-loose whitespace-pre-line text-ink">{{ $bio }}</p>
            @else
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_about', [], $site->locale->value) }}</p>
            @endif

            @include('sites.partials.checklist', ['items' => $checklist ?? [], 'listClass' => 'grid w-full max-w-2xl gap-3 text-start text-ink sm:grid-cols-2', 'iconClass' => 'mt-0.5 size-5 text-accent'])

            @if ((filled($content['button_label'] ?? null) && filled($content['button_url'] ?? null)) || ($cv ?? null))
                <div class="flex flex-wrap items-center gap-3 justify-center">
                    @if (filled($content['button_label'] ?? null) && filled($content['button_url'] ?? null))
                        <x-sites.link :href="$content['button_url']" dir="auto" class="site-button-secondary inline-flex w-fit items-center rounded-site border border-primary px-8 py-4 text-sm font-semibold text-primary-ink transition hover:bg-primary/5">{{ $content['button_label'] }}</x-sites.link>
                    @endif
                    <x-sites.cv-button :cv="$cv ?? null" class="site-button-secondary inline-flex w-fit items-center gap-2 rounded-site border border-primary px-8 py-4 text-sm font-semibold text-primary-ink transition hover:bg-primary/5" />
                </div>
            @endif
        </div>
    </x-sites.section>
@endif
