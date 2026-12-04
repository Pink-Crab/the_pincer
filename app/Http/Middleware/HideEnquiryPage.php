<?php

namespace App\Http\Middleware;

use App\Support\LocalEnquiry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The enquiry page is a normal pages entry, so Statamic would serve it everywhere. Outside the demo environments it
 * answers 404 instead, so nobody reaches a form that cannot send yet.
 */
class HideEnquiryPage
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! LocalEnquiry::listed() && ($url = LocalEnquiry::pageUrl())) {
            $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
            abort_if($path !== '' && $request->is($path), 404);
        }

        return $next($request);
    }
}
