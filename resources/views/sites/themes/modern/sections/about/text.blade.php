{{-- Modern · About. A large statement on a glass card; the checklist and button follow it when filled. --}}
@php
    $body = $content['body'] ?? null;
    $bio = $site->profile?->bio;
@endphp

@if (filled($body) || filled($bio) || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="scroll-mt-24 px-6 py-16 sm:py-24">
        <div class="mx-auto max-w-6xl rounded-site border border-line bg-surface/60 p-8 backdrop-blur sm:p-14">
            @if (filled($content['title'] ?? null))
                <h2 class="inline-flex items-center gap-3 font-heading text-sm font-semibold text-accent-ink">
                    <span class="h-px w-8 bg-linear-to-r rtl:bg-linear-to-l from-primary to-accent"></span>
                    {{ $content['title'] }}
                </h2>
            @endif

            <div class="mt-6 flex max-w-4xl flex-col gap-8">
                @if (filled($body))
                    <x-sites.rich-text :html="$body" class="text-2xl leading-relaxed text-ink sm:text-3xl" />
                @elseif (filled($bio))
                    <p class="text-2xl leading-relaxed whitespace-pre-line text-ink sm:text-3xl">{{ $bio }}</p>
                @else
                    <p class="rounded-site border border-dashed border-line p-4 text-base text-muted">{{ __('site.preview.no_about', [], $site->locale->value) }}</p>
                @endif

                @include('sites.partials.checklist', ['items' => $checklist ?? [], 'listClass' => 'grid gap-3 text-lg text-ink sm:grid-cols-2', 'iconClass' => 'mt-1 size-5 text-accent'])

                @if ((filled($content['button_label'] ?? null) && filled($content['button_url'] ?? null)) || ($cv ?? null))
                    <div class="flex flex-wrap items-center gap-3">
                        @if (filled($content['button_label'] ?? null) && filled($content['button_url'] ?? null))
                            <x-sites.link :href="$content['button_url']" dir="auto" class="inline-flex items-center rounded-full bg-linear-to-r rtl:bg-linear-to-l from-primary to-accent px-7 py-3.5 font-semibold text-on-primary shadow-lg shadow-primary/25 transition hover:shadow-primary/40">{{ $content['button_label'] }}</x-sites.link>
                        @endif
                        <x-sites.cv-button :cv="$cv ?? null" class="site-button-secondary inline-flex items-center gap-2 rounded-full border border-line bg-surface/60 px-7 py-3.5 font-semibold text-ink backdrop-blur transition hover:border-primary/60" />
                    </div>
                @endif
            </div>
        </div>
    </x-sites.section>
@endif
