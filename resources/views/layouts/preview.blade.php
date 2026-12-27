{{--
    Bare document for the editor's preview iframe (plan §5.9): no dashboard chrome, never indexed.
    $locale is the website's language, which can differ from the dashboard's.
--}}
@props([
    'title' => null,
    'locale' => null,
])

@php($locale = $locale instanceof \App\Enums\Locale ? $locale : \App\Enums\Locale::current())

<!DOCTYPE html>
<html lang="{{ $locale->value }}" dir="{{ $locale->direction() }}">
    <head>
        @include('partials.head', ['title' => $title, 'noindex' => true])
    </head>
    <body class="bg-white font-sans text-stone-900 antialiased">
        {{ $slot }}
    </body>
</html>
