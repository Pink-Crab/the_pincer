<?php

namespace App\Support;

use Illuminate\Http\Request;

final class LocalEnquiry
{
    public static function available(Request $request): bool
    {
        if (! config('pincer.local_enquiry_enabled') || ! app()->environment(['local', 'testing'])) {
            return false;
        }

        $hosts = [$request->getHost()];
        if ($forwarded = $request->header('X-Forwarded-Host')) {
            $hosts[] = parse_url('http://'.explode(',', $forwarded)[0], PHP_URL_HOST);
        }

        return collect($hosts)->every(fn ($host) => in_array($host, ['127.0.0.1', 'localhost'], true));
    }
}
