<?php

namespace Tests\Feature;

use App\Support\SiteDiscovery;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\Request;
use Tests\TestCase;

class DiscoveryTest extends TestCase
{
    public function test_production_pages_are_indexable_with_canonical_social_and_publisher_metadata(): void
    {
        foreach (['/', '/built-with', '/built-with/menus', '/cookie-policy'] as $path) {
            $html = $this->get('https://pinkpincer.co.uk'.$path.'?utm_source=test')->assertOk()
                ->assertHeaderMissing('X-Robots-Tag')->getContent();
            $this->assertStringNotContainsString('noindex', $html);
            $this->assertStringContainsString('<link rel="canonical" href="https://pinkpincer.co.uk'.$path.'">', $html);
            $this->assertStringContainsString('content="summary_large_image"', $html);
            $this->assertStringContainsString('https://pinkpincer.co.uk/assets/brand/social-card.png', $html);
            preg_match('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $match);
            $schema = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame(['WebSite', 'Organization', 'WebPage'], array_column($schema['@graph'], '@type'));
            $this->assertSame('PinkCrab', $schema['@graph'][1]['name']);
        }
    }

    public function test_development_hosts_and_previews_remain_excluded_from_indexing_and_tracking(): void
    {
        $this->get('/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('data-tracking-enabled="false"', false);

        $this->app['env'] = 'production';
        foreach (['https://localhost/', 'https://pinkpincer.co.uk/preview', 'https://pinkpincer.co.uk/preview/home',
            'https://pinkpincer.co.uk/!/preview', 'https://pinkpincer.co.uk/?live-preview=1', 'https://pinkpincer.co.uk/?token=preview'] as $url) {
            $this->assertFalse(SiteDiscovery::analytics(Request::create($url)), $url);
            $this->assertFalse(SiteDiscovery::indexable(Request::create($url)), $url);
        }
        $this->assertTrue(SiteDiscovery::analytics(Request::create('https://pinkpincer.co.uk/about')));
        $this->get('https://pinkpincer.co.uk/no-such-page')->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_the_sitemap_is_valid_xml_and_all_of_its_urls_resolve(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $urls = array_map(fn ($url) => (string) $url->loc, iterator_to_array($xml->url, false));
        $this->assertContains('https://pinkpincer.co.uk/', $urls);
        $this->assertContains('https://pinkpincer.co.uk/cookie-policy', $urls);
        $this->assertContains('https://pinkpincer.co.uk/built-with/events', $urls);
        $this->assertNotContains('https://pinkpincer.co.uk/people/jo-ellis', $urls);
        $this->assertSame(count($urls), count(array_unique($urls)));
        foreach ($urls as $url) {
            $this->assertSame('pinkpincer.co.uk', parse_url($url, PHP_URL_HOST));
            $this->get($url)->assertOk();
        }
    }

    public function test_referral_links_and_image_alternatives_across_public_pages(): void
    {
        $this->get('/sitemap.xml');
        foreach (['/', '/menus', '/whats-on', '/spaces', '/people', '/about', '/enquire', '/built-with', '/cookie-policy'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $document = new DOMDocument;
            $previous = libxml_use_internal_errors(true);
            $document->loadHTML($html);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            foreach ((new DOMXPath($document))->query('//a[@href]') as $link) {
                $href = $link->getAttribute('href');
                if ($href === 'https://in-a-box.online/webdev/sites/statamic/') {
                    $this->assertSame('/built-with', $path);
                    $this->assertSame(1, (new DOMXPath($document))->query('//main//a[@href="https://in-a-box.online/webdev/sites/statamic/"]')->length);
                    $this->assertStringNotContainsString('nofollow', $link->getAttribute('rel'));

                    continue;
                }
                if (in_array(parse_url($href, PHP_URL_HOST), ['pinkcrab.co.uk', 'in-a-box.online'], true)) {
                    parse_str(parse_url($href, PHP_URL_QUERY) ?? '', $query);
                    $this->assertSame('pinkpincer', $query['utm_source'] ?? null, $path.' '.$href);
                }
            }
            foreach ($document->getElementsByTagName('img') as $image) {
                if ($image->getAttribute('aria-hidden') === 'true') {
                    $this->assertSame('', $image->getAttribute('alt'));
                } else {
                    $this->assertNotSame('', trim($image->getAttribute('alt')), $path.' '.$image->getAttribute('src'));
                }
            }
        }
    }

    public function test_cookie_policy_and_controls_are_available_without_loading_optional_scripts(): void
    {
        $this->get('/cookie-policy')->assertOk()->assertSee('Cookie settings')->assertSee('180 days')
            ->assertSee('Microsoft Clarity')->assertSee('Google Analytics')->assertSee('Umami')
            ->assertDontSee('<script src="https://www.googletagmanager.com', false)
            ->assertDontSee('<script src="https://www.clarity.ms', false);
    }
}
