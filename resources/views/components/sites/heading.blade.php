{{--
    The title and introduction at the top of a website section, styled with the theme tokens.
    Both are the owner's words, so they get dir="auto". Prints nothing when both are empty.

    <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" align="center" />

    align: start (default) or center.
--}}
@props([
    'title' => null,
    'intro' => null,
    'align' => 'start',
])

@php
    $centered = $align === 'center';
@endphp

@if (filled($title) || filled($intro))
    <div {{ $attributes->class(['flex max-w-2xl flex-col gap-4', 'mx-auto items-center text-center' => $centered]) }}>
        @if (filled($title))
            <h2 dir="auto" @class(['flex flex-col gap-3 font-heading text-3xl font-bold text-balance sm:text-4xl', 'items-center' => $centered])>
                {{ $title }}
                <span aria-hidden="true" class="h-1 w-12 rounded-site bg-accent"></span>
            </h2>
        @endif

        @if (filled($intro))
            <p dir="auto" class="text-lg leading-relaxed whitespace-pre-line text-muted">{{ $intro }}</p>
        @endif
    </div>
@endif
