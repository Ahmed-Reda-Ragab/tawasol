<?php

declare(strict_types=1);

/*
 * The proxies in front of the app (read by Laravel's TrustProxies middleware, P4-13).
 *
 * Behind a load balancer or Cloudflare, the request reaches PHP from the proxy: without
 * trusting it, every visitor has the proxy's IP (so all of them share one rate limit),
 * and HTTPS looks like HTTP (no Secure cookies, no Strict-Transport-Security).
 *
 * - proxies: "*" trusts whoever connects (only when the server accepts connections from
 *   the proxy alone, for example a firewall that lets Cloudflare's ranges in), or a
 *   comma-separated list of IPs or CIDR ranges. Empty trusts no proxy.
 */

return [

    'proxies' => env('TRUSTED_PROXIES'),

];
