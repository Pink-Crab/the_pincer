<?php

namespace App\Support;

use Illuminate\Http\Request;

final class SiteDiscovery
{
    public static function preview(Request $request): bool
    {
        return $request->is('preview', 'preview/*', '!/*')
            || $request->has('live-preview') || $request->has('token');
    }

    public static function productionHost(Request $request): bool
    {
        return $request->getHost() === parse_url(config('pincer.site_url'), PHP_URL_HOST);
    }

    public static function indexable(Request $request): bool
    {
        return self::productionHost($request) && ! self::preview($request);
    }

    public static function analytics(Request $request): bool
    {
        return app()->environment('production') && self::indexable($request);
    }

    public static function url(string $path): string
    {
        $path = parse_url($path, PHP_URL_PATH) ?: '/';

        return rtrim(config('pincer.site_url'), '/').($path === '/' ? '/' : '/'.trim($path, '/'));
    }
}
