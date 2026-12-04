<?php

namespace App\Http\Middleware;

use App\Support\SiteDiscovery;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Response headers for the public site. The control panel is left alone: it needs inline scripts and its own
 * Vite tags, so it gets neither the policy nor the nonce.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is(config('statamic.cp.route', 'cp'), config('statamic.cp.route', 'cp').'/*')) {
            return $next($request);
        }

        // The {{ vite }} tag adds this nonce to the site's own script and style tags.
        Vite::useCspNonce();

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if (! SiteDiscovery::indexable($request) || $response->isClientError() || $response->isServerError()) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        // Laravel's local debug error page is built from inline code; every page of the site itself is not.
        if (! ($response->isServerError() && config('app.debug')) && ! Vite::isRunningHot()) {
            $response->headers->set('Content-Security-Policy', $this->policy(Vite::cspNonce()));
        }

        if ($request->isSecure() && config('pincer.hsts_max_age') > 0) {
            $response->headers->set('Strict-Transport-Security', 'max-age='.config('pincer.hsts_max_age'));
        }

        return $response;
    }

    /** Self-hosted assets, Turnstile and the selected analytics providers. Scripts retain a per-response nonce. */
    private function policy(string $nonce): string
    {
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' https://challenges.cloudflare.com https://www.googletagmanager.com https://www.google-analytics.com https://*.clarity.ms https://stats.pinkcrab.co.uk",
            "style-src 'self' 'nonce-{$nonce}'",
            "img-src 'self' data: https://*.google-analytics.com https://www.googletagmanager.com https://*.clarity.ms https://c.bing.com",
            "font-src 'self'",
            "connect-src 'self' https://challenges.cloudflare.com https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com https://*.clarity.ms https://c.bing.com https://stats.pinkcrab.co.uk",
            'frame-src https://challenges.cloudflare.com',
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);
    }
}
