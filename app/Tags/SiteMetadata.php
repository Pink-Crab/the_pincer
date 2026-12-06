<?php

namespace App\Tags;

use App\Support\SiteDiscovery;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Vite;
use Statamic\Facades\GlobalSet;
use Statamic\Tags\Tags;

class SiteMetadata extends Tags
{
    /** When the entry was last saved: its updated_at, else the content file's own modified time. Null off an entry (the 404 page, a route). */
    private function lastModified(): ?Carbon
    {
        $date = $this->context->raw('last_modified');

        return $date instanceof Carbon ? $date : null;
    }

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
        $modified = $this->lastModified();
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
                    'identifier' => $publisher->get('company_number'),
                    // Each address was read from its own primary source on 6 Dec 2026 (see PIN-1003); LinkedIn and Google Business Profile could not be verified and are left out.
                    'sameAs' => [
                        'https://find-and-update.company-information.service.gov.uk/company/'.$publisher->get('company_number'),
                        'https://github.com/Pink-Crab',
                        'https://in-a-box.online/',
                    ],
                    'description' => 'PinkCrab is the company behind MultiVac (In-A-Box) and this Statamic demonstration site.',
                ],
            ],
        ];
        if ($modified) {
            $schema['@graph'][] = [
                '@type' => 'WebPage', '@id' => $canonical.'#webpage', 'url' => $canonical, 'name' => $pageTitle,
                'isPartOf' => ['@id' => SiteDiscovery::url('/').'#website'], 'dateModified' => $modified->toIso8601String(),
            ];
        }

        return view('partials.site-metadata', compact('title', 'pageTitle', 'description', 'canonical', 'image', 'indexable', 'nonce', 'schema', 'name'))->render();
    }
}
