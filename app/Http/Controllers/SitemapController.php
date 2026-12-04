<?php

namespace App\Http\Controllers;

use App\Support\LocalEnquiry;
use App\Support\SiteDiscovery;
use Illuminate\Http\Response;
use Statamic\Facades\Entry;

final class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = Entry::query()->where('published', true)->get()
            ->filter(fn ($entry) => $entry->status() === 'published' && $entry->uri() !== null)
            ->reject(fn ($entry) => $entry->get('redirect') || $entry->get('noindex'))
            ->map(fn ($entry) => SiteDiscovery::url($entry->uri()))
            ->reject(fn ($url) => ! LocalEnquiry::listed() && $url === SiteDiscovery::url(LocalEnquiry::pageUrl() ?? '/enquire'))
            ->unique()->sort()->values();

        return response()->view('sitemap', compact('urls'), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
