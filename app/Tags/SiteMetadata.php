<?php

namespace App\Tags;

use App\Support\SiteDiscovery;
use Illuminate\Support\Facades\Vite;
use Statamic\Facades\GlobalSet;
use Statamic\Tags\Tags;

class SiteMetadata extends Tags
{
    public function index(): string
    {
        $pub = GlobalSet::findByHandle('pub_details')->inDefaultSite();
        $publisher = GlobalSet::findByHandle('pinkcrab_details')->inDefaultSite();
        $name = $pub->get('pub_name');
        $pageTitle = (string) $this->context->value('title', $name);
        $canonical = SiteDiscovery::url((string) $this->context->value('permalink', request()->getPathInfo()));
        $title = $canonical === SiteDiscovery::url('/')
            ? $name.' | Statamic demo by MultiVac' : $pageTitle.' · '.$name;
        if (str_starts_with(parse_url($canonical, PHP_URL_PATH), '/built-with/')) {
            $title = $pageTitle.' · Build notes · '.$name;
        }
        $description = strip_tags((string) ($this->context->value('meta_description')
            ?: $this->context->value('standfirst') ?: $this->context->value('summary') ?: $pub->get('fiction_notice')));
        $image = SiteDiscovery::url('/assets/brand/social-card.png');
        $indexable = SiteDiscovery::indexable(request());
        $nonce = Vite::cspNonce();
        $schema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebSite', '@id' => SiteDiscovery::url('/').'#website',
                    'url' => SiteDiscovery::url('/'), 'name' => $name,
                    'description' => 'A fictional pub demonstrating Statamic CMS, built by MultiVac for PinkCrab. Nothing can be booked.',
                    'inLanguage' => 'en-GB', 'publisher' => ['@id' => SiteDiscovery::url('/').'#publisher'],
                ],
                [
                    '@type' => 'Organization', '@id' => SiteDiscovery::url('/').'#publisher',
                    'name' => 'PinkCrab', 'legalName' => $publisher->get('legal_name'),
                    'url' => 'https://pinkcrab.co.uk/', 'email' => $publisher->get('email'),
                    'sameAs' => ['https://in-a-box.online/'],
                    'description' => 'PinkCrab is the company behind MultiVac (In-A-Box) and this Statamic demonstration site.',
                ],
            ],
        ];

        return view('partials.site-metadata', compact('title', 'pageTitle', 'description', 'canonical', 'image', 'indexable', 'nonce', 'schema', 'name'))->render();
    }
}
