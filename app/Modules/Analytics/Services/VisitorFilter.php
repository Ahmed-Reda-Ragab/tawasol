<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Services;

use Illuminate\Http\Request;

/**
 * Decides whether a request to a public page is a person's visit (P3-11). Not counted:
 *
 * - anything but GET (a HEAD request only checks the page);
 * - a prefetch or prerender the browser makes on its own (Sec-Purpose, Purpose, X-Moz);
 * - a bot, crawler, link preview (WhatsApp, Telegram…), monitor or script, by its user
 *   agent, and a request without one;
 * - the owner's own look at the website: a request sent from the dashboard (its referrer
 *   is the dashboard's host), such as "View website". Websites that share that host, at
 *   /{slug}, are not the dashboard. The draft preview never reaches the public site at all.
 */
final class VisitorFilter
{
    /**
     * Parts of the user agents of crawlers, link previews, monitors, headless browsers,
     * AI crawlers and HTTP libraries.
     */
    private const string BOT_PATTERN = '~bot\b|bot/|crawl|spider|slurp|archiver|facebookexternalhit|facebookcatalog|meta-external'
        .'|whatsapp|embedly|preview|lighthouse|pagespeed|headless|phantomjs|selenium|puppeteer'
        .'|playwright|monitor|uptime|pingdom|statuscake|curl|wget|httpie|python|java/|go-http-client|okhttp|axios|node-fetch'
        .'|undici|libwww|perl|ruby|guzzle|scrapy|httpclient|validator|semrush|ahrefs|mj12|dotbot|petalbot|bytespider|yandex'
        .'|baidu|sogou|seznam|gptbot|chatgpt|oai-searchbot|claude|anthropic|perplexity|ccbot|cohere|amazonbot|applebot'
        .'|google-inspectiontool|googleother|bingpreview~i';

    public function counts(Request $request): bool
    {
        return $request->getMethod() === Request::METHOD_GET
            && ! $this->isPrefetch($request)
            && ! $this->isBot((string) $request->userAgent())
            && ! $this->isFromDashboard($request);
    }

    public function isBot(string $userAgent): bool
    {
        return trim($userAgent) === '' || preg_match(self::BOT_PATTERN, $userAgent) === 1;
    }

    private function isPrefetch(Request $request): bool
    {
        $purpose = strtolower(implode(' ', array_filter([
            $request->headers->get('Sec-Purpose'),
            $request->headers->get('Purpose'),
            $request->headers->get('X-Purpose'),
            $request->headers->get('X-Moz'),
        ])));

        return str_contains($purpose, 'prefetch') || str_contains($purpose, 'prerender') || str_contains($purpose, 'preview');
    }

    private function isFromDashboard(Request $request): bool
    {
        $referrer = (string) $request->headers->get('referer');
        $host = parse_url($referrer, PHP_URL_HOST);
        $dashboard = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (! is_string($host) || ! is_string($dashboard) || strcasecmp($host, $dashboard) !== 0) {
            return false;
        }

        if (config('sites.address') === 'subdomain') {
            return true;
        }

        // The app's own pages are the home page and the reserved names; anything else is a website.
        $first = explode('/', trim((string) parse_url($referrer, PHP_URL_PATH), '/'))[0];

        return $first === '' || in_array($first, (array) config('sites.reserved_slugs'), true);
    }
}
