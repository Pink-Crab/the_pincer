<?php

namespace App\Http\Middleware;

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

        // Laravel's local debug error page is built from inline code; every page of the site itself is not.
        if (! ($response->isServerError() && config('app.debug')) && ! Vite::isRunningHot()) {
            $response->headers->set('Content-Security-Policy', $this->policy(Vite::cspNonce()));
        }

        if ($request->isSecure() && config('pincer.hsts_max_age') > 0) {
            $response->headers->set('Strict-Transport-Security', 'max-age='.config('pincer.hsts_max_age'));
        }

        return $response;
    }

    /** Same-origin only: the site self-hosts its fonts, images, CSS and JavaScript and posts its form to itself. */
    private function policy(string $nonce): string
    {
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' https://challenges.cloudflare.com",
            "style-src 'self' 'nonce-{$nonce}'",
            "img-src 'self' data:",
            "font-src 'self'",
            "connect-src 'self' https://challenges.cloudflare.com",
            'frame-src https://challenges.cloudflare.com',
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);
    }
}
