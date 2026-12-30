<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Http\Origin;
use Closure;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers on every response of the app (P4-13, config/security.php).
 *
 * A header the response already has is kept: public websites set a stricter set of their
 * own (ServePublicSite: no framing at all, no cookies), and a few responses (QR codes,
 * uploaded media) set a tighter Content-Security-Policy.
 *
 * - X-Content-Type-Options nosniff and Referrer-Policy strict-origin-when-cross-origin.
 * - Framing by the app itself only (X-Frame-Options SAMEORIGIN and frame-ancestors 'self'):
 *   the editor, the style page, the theme gallery and onboarding show the website's preview
 *   (websites.preview) in an iframe on the same origin.
 * - Permissions-Policy: no camera, microphone, location, payment or similar feature.
 * - Strict-Transport-Security, on HTTPS requests only.
 * - No X-Powered-By header with PHP's version (set expose_php = Off in php.ini as well).
 * - The dashboard's Content-Security-Policy: scripts, styles and fonts from the app itself
 *   or ASSET_URL. Alpine's standard build evaluates its expressions with new Function(), so
 *   scripts need 'unsafe-eval'; there is no inline script, so no 'unsafe-inline' for them.
 *   Styles need 'unsafe-inline' (the self-hosted @font-face block, style="" attributes and
 *   the theme's CSS variables in the preview). Not sent while Vite's dev server runs.
 */
final class SecurityHeaders
{
    /**
     * The request attribute a page with a Turnstile widget sets to the widget's origin, which
     * its policy then allows as a script and a frame.
     */
    public const string CHALLENGE_ORIGIN = 'csp.challenge_origin';

    public function __construct(private readonly Vite $vite) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        header_remove('X-Powered-By');
        $response->headers->remove('X-Powered-By');

        $this->setMissing($response, 'X-Content-Type-Options', 'nosniff');
        $this->setMissing($response, 'Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->setMissing($response, 'X-Frame-Options', 'SAMEORIGIN');
        $this->setMissing($response, 'Permissions-Policy', (string) config('security.permissions_policy'));

        if ($request->isSecure()) {
            $this->setMissing($response, 'Strict-Transport-Security', $this->transportSecurity());
        }

        if ($this->sendsPolicy($response)) {
            $header = config('security.csp.report_only') === true ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
            $response->headers->set($header, $this->contentSecurityPolicy($request->attributes->get(self::CHALLENGE_ORIGIN)));
        }

        return $response;
    }

    private function setMissing(Response $response, string $name, string $value): void
    {
        if ($value !== '' && ! $response->headers->has($name)) {
            $response->headers->set($name, $value);
        }
    }

    private function transportSecurity(): string
    {
        $maxAge = max(0, (int) config('security.hsts.max_age'));

        return 'max-age='.$maxAge.(config('security.hsts.include_subdomains') === true ? '; includeSubDomains' : '');
    }

    private function sendsPolicy(Response $response): bool
    {
        return config('security.csp.enabled') === true
            && ! $this->vite->isRunningHot()
            && ! $response->headers->has('Content-Security-Policy')
            && ! $response->headers->has('Content-Security-Policy-Report-Only');
    }

    /**
     * Images also from the media disk and as data:/blob: URLs (upload previews); requests
     * and frames to the app itself only; forms post to the app or to an origin listed in
     * security.csp.form_action (a hosted checkout); no plugins and no base tag.
     */
    private function contentSecurityPolicy(mixed $challengeOrigin): string
    {
        $challenge = is_string($challengeOrigin) ? ' '.$challengeOrigin : '';
        $assetSources = ["'self'", Origin::of(config('app.asset_url'))];
        $assets = $this->sources($assetSources);
        $images = $this->sources([
            ...$assetSources,
            Origin::of(config('filesystems.disks.public.url')),
            Origin::of(config('filesystems.disks.'.config('media-library.disk_name').'.url')),
            'data:',
            'blob:',
        ]);

        /** @var list<mixed> $formTargets */
        $formTargets = (array) config('security.csp.form_action', []);
        $forms = $this->sources(["'self'", ...array_map(static fn (mixed $url): string => Origin::of($url), $formTargets)]);

        return implode('; ', [
            "default-src 'self'",
            "script-src {$assets} 'unsafe-eval'{$challenge}",
            "style-src {$assets} 'unsafe-inline'",
            "font-src {$assets}",
            "img-src {$images}",
            "connect-src 'self'",
            "frame-src 'self'{$challenge}",
            "form-action {$forms}",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
        ]);
    }

    /**
     * @param  list<string>  $sources
     */
    private function sources(array $sources): string
    {
        return implode(' ', array_unique(array_filter($sources, static fn (string $source): bool => $source !== '')));
    }
}
