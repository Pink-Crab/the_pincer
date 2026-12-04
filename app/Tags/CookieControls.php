<?php

namespace App\Tags;

use App\Support\SiteDiscovery;
use Statamic\Tags\Tags;

class CookieControls extends Tags
{
    public function index(): string
    {
        return view('partials.cookie-controls', [
            'enabled' => SiteDiscovery::analytics(request()),
            'analytics' => config('pincer.analytics'),
        ])->render();
    }
}
