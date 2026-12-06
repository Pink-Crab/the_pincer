<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends the other address forms of the production site to its one canonical origin with a 301, keeping path and
 * query: http://pinkpincer.co.uk, http://www.pinkpincer.co.uk and https://www.pinkpincer.co.uk all land on
 * https://pinkpincer.co.uk. Any other host (the dev box, localhost) is left alone. This is the application layer;
 * the host's own redirect (Plesk) is not managed from this repo and is not relied on.
 */
class CanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $origin = parse_url(config('pincer.site_url'));
        $host = $request->getHost();

        if ($host !== $origin['host'] && $host !== 'www.'.$origin['host']) {
            return $next($request);
        }

        // A proxy in front of PHP may terminate TLS; honour its header as well as the connection itself.
        $secure = $request->isSecure() || strtolower((string) $request->headers->get('X-Forwarded-Proto')) === 'https';

        if ($host === $origin['host'] && $secure) {
            return $next($request);
        }

        return redirect()->to(rtrim(config('pincer.site_url'), '/').$request->getRequestUri(), 301);
    }
}
