{{--
    A page of a published website that is not its sections, in the website's theme (fonts,
    colours, corners) with its name on top and the "Report this site" line at the bottom:
    $page "privacy", the privacy notice every form links to (P4-11), or "missing", the
    website's own "page not found" (P4-13). Stateless: no session, no CSRF, no script.

    $theme (Theme), $site (SiteContext: language, live profile), $websiteName (string),
    $homeUrl (the website in this language), $reportUrl (string), $turnstile (bool, forms use Cloudflare Turnstile).
--}}
@php
    $language = $site->locale->value;
    $siteName = $site->profile?->name ?? $websiteName;
    $owner = filled($site->profile?->name) ? $site->profile->name : __('site.privacy.owner_fallback', [], $language);
    $legal = static fn (string $document): string => rtrim((string) config('app.url'), '/').route('legal.show', ['document' => $document, 'lang' => $language], false);
    $title = $page === 'privacy' ? __('site.privacy.title', [], $language) : __('site.missing.title', [], $language);
    $heading = 'font-heading text-xl font-semibold text-ink';
@endphp
<!DOCTYPE html>
<html lang="{{ $language }}" dir="{{ $site->locale->direction() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ $title }} · {{ $siteName }}</title>
        @fonts($theme->fontAliases())
        <style>{!! $theme->cssVariables() !!}</style>
        @vite([$theme->stylesheet()])
    </head>
    <body class="flex min-h-screen flex-col bg-page font-body text-ink antialiased" data-plain-page="{{ $page }}">
        <header class="border-b border-line bg-surface">
            <div class="mx-auto flex max-w-3xl items-center justify-between gap-4 px-6 py-5">
                <a href="{{ $homeUrl }}" dir="auto" class="font-heading text-lg font-semibold text-ink hover:text-primary-ink">{{ $siteName }}</a>
            </div>
        </header>

        <main class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-8 px-6 py-12">
            @if ($page === 'privacy')
                <div class="flex flex-col gap-3">
                    <h1 class="font-heading text-3xl font-semibold text-ink">{{ $title }}</h1>
                    <p class="leading-relaxed text-muted">{{ __('site.privacy.intro', ['owner' => $owner], $language) }}</p>
                </div>

                <section class="flex flex-col gap-2">
                    <h2 class="{{ $heading }}">{{ __('site.privacy.who_title', [], $language) }}</h2>
                    <p class="leading-relaxed">{{ __('site.privacy.who', ['owner' => $owner], $language) }}</p>
                </section>

                <section class="flex flex-col gap-2" data-privacy-contact>
                    <h2 class="{{ $heading }}">{{ __('site.privacy.contact_title', [], $language) }}</h2>
                    <p class="leading-relaxed">{{ __('site.privacy.contact', ['owner' => $owner], $language) }}</p>
                    @if (filled($site->profile?->publicEmail) || filled($site->profile?->publicPhone))
                        <ul class="flex flex-col gap-1">
                            @if (filled($site->profile?->publicEmail))
                                <li>{{ __('site.privacy.contact_email', [], $language) }} <a href="mailto:{{ $site->profile->publicEmail }}" dir="ltr" class="font-medium text-primary-ink underline underline-offset-2">{{ $site->profile->publicEmail }}</a></li>
                            @endif
                            @if (filled($site->profile?->publicPhone))
                                <li>{{ __('site.privacy.contact_phone', [], $language) }} <a href="tel:{{ preg_replace('/[^\d+]/', '', $site->profile->publicPhone) }}" dir="ltr" class="font-medium text-primary-ink underline underline-offset-2">{{ $site->profile->publicPhone }}</a></li>
                            @endif
                        </ul>
                    @endif
                    <p class="leading-relaxed text-muted">{{ __('site.privacy.contact_form', [], $language) }}</p>
                </section>

                <section class="flex flex-col gap-2">
                    <h2 class="{{ $heading }}">{{ __('site.privacy.tawasol_title', [], $language) }}</h2>
                    <p class="leading-relaxed">{{ __('site.privacy.tawasol', ['owner' => $owner], $language) }}</p>
                </section>

                <section class="flex flex-col gap-2">
                    <h2 class="{{ $heading }}">{{ __('site.privacy.stored_title', [], $language) }}</h2>
                    <p class="leading-relaxed">{{ __('site.privacy.stored', [], $language) }}</p>
                    @if ($turnstile)
                        <p class="leading-relaxed">{{ __('site.privacy.turnstile', [], $language) }}</p>
                    @endif
                    <p class="leading-relaxed">{{ __('site.privacy.retention', ['owner' => $owner], $language) }}</p>
                </section>

                <section class="flex flex-col gap-2">
                    <h2 class="{{ $heading }}">{{ __('site.privacy.links_title', [], $language) }}</h2>
                    <ul class="flex flex-col gap-1">
                        <li><a href="{{ $legal('privacy') }}" rel="noopener" class="font-medium text-primary-ink underline underline-offset-2">{{ __('site.privacy.tawasol_privacy', [], $language) }}</a></li>
                        <li><a href="{{ $legal('data-processing') }}" rel="noopener" class="font-medium text-primary-ink underline underline-offset-2">{{ __('site.privacy.tawasol_processing', [], $language) }}</a></li>
                    </ul>
                </section>

                <p><a href="{{ $homeUrl }}" class="site-button inline-flex items-center rounded-site bg-primary px-6 py-3 text-sm font-semibold text-on-primary">{{ __('site.privacy.back', [], $language) }}</a></p>
            @else
                <div class="flex flex-1 flex-col items-center justify-center gap-5 py-12 text-center">
                    <p class="font-heading text-6xl font-bold text-primary" aria-hidden="true">404</p>
                    <h1 class="font-heading text-3xl font-semibold text-ink">{{ $title }}</h1>
                    <p class="max-w-md leading-relaxed text-muted">{{ __('site.missing.message', [], $language) }}</p>
                    <a href="{{ $homeUrl }}" class="site-button inline-flex items-center rounded-site bg-primary px-6 py-3 text-sm font-semibold text-on-primary">{{ __('site.missing.home', [], $language) }}</a>
                </div>
            @endif
        </main>

        @include('sites.partials.report-link', ['reportUrl' => $reportUrl, 'madeWithUrl' => null, 'site' => $site])
    </body>
</html>
