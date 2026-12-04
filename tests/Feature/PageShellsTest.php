<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Tests\TestCase;

/** Every public page renders inside the shared layout with the fiction notice and the PinkCrab footer. */
class PageShellsTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function routes(): array
    {
        return collect([
            '/', '/menus', '/menus/main-menu', '/menus/sunday-lunch', '/menus/drinks',
            '/whats-on', '/whats-on/thursday-quiz', '/whats-on/acoustic-friday', '/whats-on/sunday-folk-session',
            '/whats-on/glynn-quelch-q-and-a',
            '/spaces', '/spaces/the-dining-room', '/spaces/the-snug',
            '/people', '/about', '/enquire', '/what-we-changed', '/built-with',
        ])->mapWithKeys(fn ($uri) => [$uri => [$uri]])->all();
    }

    #[DataProvider('routes')]
    public function test_a_page_renders_with_the_fiction_notice_and_pinkcrab_footer(string $uri): void
    {
        $this->get($uri)
            ->assertOk()
            ->assertSee('Fictional demo, not a real venue and nothing can be booked.', false)
            ->assertSee('planned and built by MultiVac', false)
            ->assertSee('is a fictional pub', false)
            ->assertSee('nothing here can be booked', false)
            ->assertSee('PINKCRAB LIMITED', false)
            ->assertSee('14867072', false)
            ->assertSee('hello@pinkcrab.co.uk', false)
            ->assertSee('A PinkCrab project planned and built by', false)
            ->assertSee('MultiVac (In-A-Box)', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertDontSee('Book now', false);
    }

    public function test_an_edited_event_entry_is_reflected_in_the_listing(): void
    {
        $this->get('/whats-on')
            ->assertOk()
            ->assertSee('A fictional demo pub quiz for teams of up to six.', false)
            ->assertDontSee('Thu 21 Jan 2027', false);
    }

    public function test_build_notes_collection_contains_all_seven_routed_entries(): void
    {
        $entries = Entry::query()->where('collection', 'docs')->get()->keyBy(fn ($entry) => $entry->slug());

        foreach (['menus', 'events', 'spaces', 'people', 'forms', 'images', 'publishing'] as $slug) {
            $entry = $entries->get($slug);
            $this->assertNotNull($entry, 'Missing editable build-notes entry: '.$slug);
            $this->assertSame('/built-with/'.$slug, $entry->uri());
        }
    }

    public function test_the_enquiry_band_does_not_borrow_the_page_eyebrow(): void
    {
        $html = $this->get('/spaces')->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<section class="cta">(.*?)</section>#s', $html, $band));
        $this->assertStringNotContainsString('class="eyebrow"', $band[1]);
    }

    public function test_the_footer_has_no_unverified_phone_number(): void
    {
        $this->get('/')->assertDontSee('0115', false);
    }

    public function test_the_current_section_is_marked_in_the_navigation(): void
    {
        $this->get('/menus/sunday-lunch')->assertSee('href="/menus" aria-current="page"', false);
    }

    public function test_the_whats_on_list_is_in_date_order_and_future_only(): void
    {
        $html = $this->get('/whats-on')->assertOk()->getContent();
        preg_match_all('/<time datetime="([^"]+)">/', $html, $m);
        $stamps = array_map('strtotime', $m[1]);
        $sorted = $stamps;
        sort($sorted);

        $this->assertNotEmpty($stamps);
        $this->assertSame($sorted, $stamps);
        $this->assertGreaterThan(time(), min($stamps));
    }

    public function test_an_unknown_page_is_a_404(): void
    {
        $this->get('/no-such-page')->assertNotFound();
    }

    public function test_build_notes_fill_the_layout_header_area_instead_of_hiding_the_pub_navigation(): void
    {
        foreach (['/built-with', '/built-with/menus'] as $uri) {
            $html = $this->get($uri)->assertOk()->getContent();
            $this->assertStringContainsString('<header class="docs-masthead">', $html, $uri);
            $this->assertStringNotContainsString('class="site-nav"', $html, $uri);
            $this->assertLessThan(strpos($html, '<main'), strpos($html, 'docs-masthead'), 'the masthead is the page header');
        }

        $this->get('/built-with')->assertSee('<header class="docs-masthead"><span>PINKCRAB / BUILD NOTES</span><a href="/">', false);
        $this->get('/menus')->assertSee('<header class="site-nav"', false)->assertDontSee('docs-masthead', false);
    }

    public function test_own_page_links_come_from_the_parent_page_and_the_home_page(): void
    {
        $this->get('/whats-on/thursday-quiz')->assertSee('<a class="text-link" href="/whats-on">', false);
        $this->get('/menus/drinks')->assertSee('<a class="text-link" href="/menus">', false);
        $this->get('/spaces/the-snug')->assertSee('<a class="text-link" href="/spaces">', false);
        $this->get('/no-such-page')->assertSee('<a class="text-link" href="/">', false);
        $this->get('/about')->assertSee('<a class="wordmark" href="/">', false);

        foreach (['events' => 'whats-on', 'menus' => 'menus', 'spaces' => 'spaces', 'docs' => 'built-with'] as $collection => $page) {
            $this->assertSame('/'.$page, Entry::query()->where('collection', 'pages')->where('slug', $page)->first()->url());
            $this->assertSame('{mount}/{slug}', Collection::findByHandle($collection)->route('default'));
        }
    }
}
