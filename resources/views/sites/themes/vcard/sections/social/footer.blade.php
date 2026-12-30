{{-- vCard · Social links, under the profile card in the side column. --}}
@php
    $links = $site->profile->socialLinks ?? [];
    $showTitle = filled($content['title'] ?? null) && ($links !== [] || $site->preview);
@endphp

<x-sites.section as="footer" :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="flex flex-col gap-4 rounded-site bg-surface p-6 shadow-xl shadow-ink/10">
    @if ($showTitle)
        <h2 class="font-heading text-sm font-extrabold">{{ $content['title'] }}</h2>
    @endif

    @if ($links !== [])
        <ul class="flex flex-col divide-y divide-line">
            @foreach ($links as $link)
                <li>
                    <a href="{{ $link->url }}" rel="me noopener noreferrer" target="_blank" class="group flex items-center justify-between py-3 text-sm font-bold transition hover:text-primary-ink">
                        {{ $link->label }}
                        <svg class="size-4 text-muted transition group-hover:text-primary rtl:-scale-x-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 19.5 15-15m0 0H8.25m11.25 0v11.25" /></svg>
                    </a>
                </li>
            @endforeach
        </ul>
    @elseif ($site->preview)
        <p class="rounded-xl border border-dashed border-line p-4 text-sm text-muted">{{ __('site.preview.no_links', [], $site->locale->value) }}</p>
    @endif

    @if (filled($content['note'] ?? null))
        <p class="text-sm text-muted">{{ $content['note'] }}</p>
    @endif

    @if (filled($site->profile?->name))
        <p class="text-xs text-muted">{{ __('site.footer.rights', ['year' => now()->year, 'name' => $site->profile->name], $site->locale->value) }}</p>
    @endif
</x-sites.section>
