{{--
    Minimal · Hero · centered. Empty title and subtitle fall back to the live profile.
    Styled with the dashboard bundle until the Minimal theme's own CSS arrives (P1-05).
--}}
@php
    $title = filled($content['title'] ?? null) ? $content['title'] : $site->profile?->name;
    $subtitle = filled($content['subtitle'] ?? null) ? $content['subtitle'] : $site->profile?->headline;
    $photo = ($content['show_photo'] ?? false) ? $site->profile?->avatarUrl : null;
@endphp

<section id="{{ $anchor }}" class="px-6 py-20 sm:py-28">
    <div class="mx-auto flex max-w-3xl flex-col items-center gap-6 text-center">
        @if ($photo)
            <img src="{{ $photo }}" alt="{{ $site->profile?->name }}" width="128" height="128" class="size-32 rounded-full object-cover shadow-sm">
        @endif

        @if (filled($title))
            <h1 class="text-4xl font-bold text-balance text-stone-900 sm:text-5xl">{{ $title }}</h1>
        @endif

        @if (filled($subtitle))
            <p class="max-w-2xl text-lg text-pretty text-stone-600 sm:text-xl">{{ $subtitle }}</p>
        @endif

        @if (filled($content['button_label'] ?? null))
            <a href="#contact" class="rounded-lg bg-brand-600 px-6 py-3 text-base font-semibold text-white shadow-sm hover:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                {{ $content['button_label'] }}
            </a>
        @endif
    </div>
</section>
