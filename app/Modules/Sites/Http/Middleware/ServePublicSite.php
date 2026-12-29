<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Middleware;

use App\Modules\Sites\Services\Turnstile;
use Closure;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Illuminate\Routing\UrlGenerator;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every response on a public website's host (P1-10, the "site" middleware group).
 *
 * - The group has no session, cookie or CSRF middleware; any cookie that still slips
 *   into a response is dropped, so pages stay cacheable and user content never shares
 *   cookies with the dashboard (ADR-004).
 * - Security headers, with a CSP that allows the theme's own assets and images only
 *   (and Cloudflare Turnstile's script and frame when it is on).
 * - The website's {site} becomes the default for URLs of the site routes, so a view can
 *   print route('sites.forms.store') without knowing the address.
 *
 * Assets load from the website's own host, which this app serves from the same public/
 * folder (or from ASSET_URL when one is set, such as a CDN). Module scripts and fonts
 * are fetched with CORS, so serving them from the dashboard's host would need CORS
 * headers on every static file.
 */
final class ServePublicSite
{
    public function __construct(
        private readonly Vite $vite,
        private readonly UrlGenerator $urls,
        private readonly Turnstile $turnstile,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $site = $request->route('site');

        if (is_string($site)) {
            $this->urls->defaults(['site' => $site]);
        }

        /** @var Response $response */
        $response = $next($request);

        foreach ($response->headers->getCookies() as $cookie) {
            $response->headers->removeCookie($cookie->getName(), $cookie->getPath(), $cookie->getDomain());
        }

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-Frame-Options', 'DENY');

        if (! $this->vite->isRunningHot()) {
            $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());
        }

        return $response;
    }

    /**
     * Scripts, styles and fonts from the site itself or ASSET_URL (Alpine needs 'unsafe-eval',
     * the theme's CSS variables an inline style); images also from the public disk. No
     * plugins, no framing, no base tag, and forms post to the website itself. With
     * Turnstile on, its script and its challenge frame come from Cloudflare.
     */
    private function contentSecurityPolicy(): string
    {
        $assets = implode(' ', array_unique(array_filter(["'self'", $this->origin(config('app.asset_url'))])));
        $images = implode(' ', array_unique(array_filter([$assets, $this->origin(config('filesystems.disks.public.url'))])));
        $challenge = $this->turnstile->enabled() ? ' '.Turnstile::ORIGIN : '';

        return implode('; ', array_filter([
            "default-src 'none'",
            "script-src {$assets}{$challenge} 'unsafe-eval'",
            "style-src {$assets} 'unsafe-inline'",
            "font-src {$assets}",
            "img-src {$images} data:",
            "connect-src 'self'",
            $challenge !== '' ? 'frame-src'.$challenge : null,
            "form-action 'self'",
            "base-uri 'none'",
            "object-src 'none'",
            "frame-ancestors 'none'",
        ]));
    }

    /**
     * scheme://host[:port] of a URL, or an empty string when it is not one.
     */
    private function origin(mixed $url): string
    {
        $parts = is_string($url) ? parse_url($url) : false;

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return '';
        }

        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}
