{{-- Minimal · Social links and footer. Links come live from the profile. --}}
@php
    $links = $site->profile->socialLinks ?? [];
    $showTitle = filled($content['title'] ?? null) && ($links !== [] || $site->preview);
@endphp

<x-sites.section as="footer" :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 pt-8 pb-12">
    <div class="mx-auto flex max-w-5xl flex-col gap-8 border-t border-line pt-10">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
            <div class="flex flex-col gap-2">
                @if ($showTitle)
                    <h2 class="font-heading text-lg font-semibold">{{ $content['title'] }}</h2>
                @endif
                @if (filled($content['note'] ?? null))
                    <p class="text-muted">{{ $content['note'] }}</p>
                @endif
            </div>

            @if ($links !== [])
                <ul class="flex flex-wrap gap-2">
                    @foreach ($links as $link)
                        <li>
                            <a href="{{ $link->url }}" rel="me noopener noreferrer" target="_blank" class="inline-flex rounded-full border border-line px-4 py-2 text-sm font-medium transition hover:border-ink">{{ $link->label }}</a>
                        </li>
                    @endforeach
                </ul>
            @elseif ($site->preview)
                <p class="rounded-site border border-dashed border-line p-4 text-sm text-muted">{{ __('site.preview.no_links', [], $site->locale->value) }}</p>
            @endif
        </div>

        @if (filled($site->profile?->name))
            <p class="text-xs text-muted">{{ __('site.footer.rights', ['year' => now()->year, 'name' => $site->profile->name], $site->locale->value) }}</p>
        @endif
    </div>
</x-sites.section>
