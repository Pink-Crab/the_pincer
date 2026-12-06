<?php

namespace Tests\Feature;

use Tests\TestCase;

class TechnicalSeoTest extends TestCase
{
    public function test_every_other_address_form_of_the_home_page_redirects_once_to_the_canonical_origin(): void
    {
        foreach (['http://pinkpincer.co.uk/', 'http://www.pinkpincer.co.uk/', 'https://www.pinkpincer.co.uk/'] as $url) {
            $this->get($url)->assertStatus(301)->assertHeader('Location', 'https://pinkpincer.co.uk/');
        }
        $this->get('https://pinkpincer.co.uk/')->assertOk();
    }

    public function test_redirects_keep_the_path_and_query_and_trust_a_proxys_https_header(): void
    {
        $this->get('http://www.pinkpincer.co.uk/whats-on?month=2027-02')->assertStatus(301)
            ->assertHeader('Location', 'https://pinkpincer.co.uk/whats-on?month=2027-02');
        $this->get('http://pinkpincer.co.uk/about')->assertStatus(301)->assertHeader('Location', 'https://pinkpincer.co.uk/about');
        $this->get('http://pinkpincer.co.uk/', ['X-Forwarded-Proto' => 'https'])->assertOk();
    }

    public function test_other_hosts_are_not_redirected(): void
    {
        $this->get('http://localhost/')->assertOk();
        $this->get('https://pink-pincer.pinkcrab.space/')->assertOk();
    }

    public function test_the_verification_file_is_the_key_and_nothing_else(): void
    {
        $key = 'edca3168505ec6ece1fb2ec9d517715d';
        $this->assertSame($key, file_get_contents(public_path($key.'.txt')));
    }

    public function test_schema_is_valid_and_pages_carry_a_truthful_modified_date(): void
    {
        $html = $this->get('https://pinkpincer.co.uk/about')->assertOk()->getContent();
        preg_match('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $match);
        $schema = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('https://schema.org', $schema['@context']);
        $types = array_column($schema['@graph'], '@type');
        $this->assertContains('WebSite', $types);
        $this->assertContains('Organization', $types);
        $this->assertNotContains('Pub', $types);
        $this->assertNotContains('LocalBusiness', $types);
        $org = $schema['@graph'][array_search('Organization', $types, true)];
        $this->assertSame('14867072', $org['identifier']);
        $this->assertContains('https://github.com/Pink-Crab', $org['sameAs']);
        $this->assertStringNotContainsString('linkedin', json_encode($org['sameAs']));
        $page = $schema['@graph'][array_search('WebPage', $types, true)];
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT/', $page['dateModified']);
        $this->assertMatchesRegularExpression('#<time class="page-updated__date" datetime="'.substr($page['dateModified'], 0, 10).'">\d{1,2} \w+ \d{4}</time>#', $html);
    }
}
