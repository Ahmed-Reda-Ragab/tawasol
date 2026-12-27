{{-- Minimal · Social links & footer. Links come live from the profile. --}}
@php
    $links = $site->profile->socialLinks ?? [];
    $name = $site->profile?->name;
@endphp

<footer id="{{ $anchor }}" class="border-t border-stone-200 px-6 py-12">
    <div class="mx-auto flex max-w-5xl flex-col items-center gap-6 text-center">
        @if (filled($content['title'] ?? null) && ($links !== [] || $site->preview))
            <h2 class="text-xl font-semibold text-stone-900">{{ $content['title'] }}</h2>
        @endif

        @if ($links !== [])
            <ul class="flex flex-wrap justify-center gap-3">
                @foreach ($links as $link)
                    <li>
                        <a href="{{ $link->url }}" rel="me noopener noreferrer" target="_blank" class="inline-flex rounded-full border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700 hover:border-brand-500 hover:text-brand-700">
                            {{ $link->label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @elseif ($site->preview)
            <p class="rounded-lg border border-dashed border-stone-300 p-4 text-stone-500">{{ __('site.preview.no_links', [], $site->locale->value) }}</p>
        @endif

        @if (filled($content['note'] ?? null))
            <p class="text-stone-600">{{ $content['note'] }}</p>
        @endif

        @if (filled($name))
            <p class="text-sm text-stone-500">{{ __('site.footer.rights', ['year' => now()->year, 'name' => $name], $site->locale->value) }}</p>
        @endif
    </div>
</footer>
