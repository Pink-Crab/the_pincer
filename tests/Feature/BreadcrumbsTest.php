<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Statamic\Facades\Entry;
use Tests\TestCase;

/** Inner pages show a breadcrumb trail built from the real pages above them; kicker labels and link arrows are gone. */
class BreadcrumbsTest extends TestCase
{
    /** @return array<string, array{string, array<int, array{string, string}>}> */
    public static function trails(): array
    {
        return [
            'menu' => ['/menus/sunday-lunch', [['/', 'Home'], ['/menus', 'Menus'], ['/menus/sunday-lunch', 'Sunday lunch']]],
            'menus' => ['/menus', [['/', 'Home'], ['/menus', 'Menus']]],
            'event' => ['/whats-on/thursday-quiz', [['/', 'Home'], ['/whats-on', 'What’s on'], ['/whats-on/thursday-quiz', 'The Thursday Quiz']]],
            'snug' => ['/spaces/the-snug', [['/', 'Home'], ['/spaces', 'Our spaces'], ['/spaces/the-snug', 'The Snug']]],
            'about' => ['/about', [['/', 'Home'], ['/about', 'About']]],
            'enquire' => ['/enquire', [['/', 'Home'], ['/enquire', 'Make an enquiry']]],
            'built with' => ['/built-with', [['/', 'Home'], ['/built-with', 'Built with Statamic']]],
            'build note' => ['/built-with/events', [['/', 'Home'], ['/built-with', 'Built with Statamic'], ['/built-with/events', 'Events']]],
        ];
    }

    /** @param array<int, array{string, string}> $expected */
    #[DataProvider('trails')]
    public function test_an_inner_page_has_a_trail_of_its_real_parent_pages(string $uri, array $expected): void
    {
        $crumbs = $this->crumbs($uri);

        $this->assertSame($expected, array_map(fn ($crumb) => [$crumb['href'], $crumb['label']], $crumbs));
        $this->assertSame([false], array_values(array_unique(array_map(fn ($crumb) => $crumb['current'], array_slice($crumbs, 0, -1)))));
        $this->assertTrue(end($crumbs)['current'], 'the last step is marked as the current page');

        foreach (array_slice($crumbs, 1) as $crumb) {
            $this->get($crumb['href'])->assertOk();
        }
    }

    public function test_every_parent_in_a_trail_is_a_published_page(): void
    {
        foreach (['/menus', '/whats-on', '/spaces', '/built-with'] as $parent) {
            $this->assertNotNull(Entry::findByUri($parent), $parent);
        }
    }

    public function test_the_trail_is_an_ordered_list_in_a_labelled_nav_ahead_of_the_heading(): void
    {
        $html = $this->get('/spaces/the-snug')->assertOk()->getContent();

        $this->assertSame(1, preg_match('#<section class="intro">\s*<nav class="breadcrumbs" aria-label="Breadcrumb">\s*<ol>.*?</ol>\s*</nav>\s*<h1>The Snug</h1>#s', $html));
        $this->assertSame(1, substr_count($html, 'aria-label="Breadcrumb"'));
    }

    public function test_the_home_page_and_the_not_found_page_have_no_trail(): void
    {
        $this->get('/')->assertOk()->assertDontSee('class="breadcrumbs"', false);
        $this->get('/no-such-page')->assertNotFound()->assertDontSee('class="breadcrumbs"', false)
            ->assertSee('<a class="text-link" href="/">Go to the home page</a>', false);
    }

    public function test_the_navigation_marks_the_section_and_the_trail_marks_the_page(): void
    {
        $html = $this->get('/menus/sunday-lunch')->assertOk()->getContent();

        $this->assertStringContainsString('<a href="/menus" aria-current="true">Menus</a>', $html);
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
        $this->get('/menus')->assertSee('<a href="/menus" aria-current="page">Menus</a>', false);
    }

    public function test_seating_capacity_is_still_shown_for_each_room(): void
    {
        $this->get('/spaces/the-snug')->assertOk()->assertSee('<p class="detail">Seats up to 10</p>', false);
        $this->get('/spaces/the-dining-room')->assertOk()->assertSee('<p class="detail">Seats up to 36</p>', false);
        $this->get('/spaces')->assertOk()
            ->assertSeeInOrder(['<h2>The Dining Room</h2>', 'Seats up to 36', '<h2>The Snug</h2>', 'Seats up to 10'], false);
    }

    public function test_menu_serving_times_are_still_shown(): void
    {
        $this->get('/menus/sunday-lunch')->assertSee('<p class="detail">Served Sundays, 12–4pm</p>', false);
        $this->get('/menus/main-menu')->assertSee('<p class="detail">Served Wednesday to Saturday</p>', false);
        $this->get('/menus/drinks')->assertSee('<p class="detail">Served at the bar</p>', false);
    }

    public function test_calls_to_action_keep_their_words_and_destinations(): void
    {
        config()->set('services.turnstile.site_key', 'test-turnstile-site-key');
        config()->set('services.turnstile.secret_key', 'test-turnstile-secret-key');
        $this->get('/spaces/the-snug')->assertSee('<a class="button" href="/enquire?room=the-snug">Make an enquiry</a>', false);
        $this->get('/whats-on/thursday-quiz')->assertSee('<a class="button" href="/enquire?event=thursday-quiz">Make an enquiry</a>', false);
        $this->get('/about')->assertSee('<li class="site-nav__cta"><a class="button" href="/enquire">Make an enquiry</a></li>', false);
        $this->get('/')->assertSee('<a class="button" href="/menus">Explore the menus</a>', false);
        $this->get('/spaces')->assertSee('<a class="text-link" href="/spaces/the-snug">Explore the room</a>', false);
        $this->get('/enquire')->assertSee('<form', false)->assertSee('Send demo enquiry</button>', false);
    }

    public function test_build_notes_are_listed_in_their_set_order(): void
    {
        $this->get('/built-with')->assertOk()->assertSeeInOrder([
            '/built-with/menus', '/built-with/events', '/built-with/spaces', '/built-with/people',
            '/built-with/forms', '/built-with/images', '/built-with/publishing',
        ], false);
    }

    #[DataProvider('publicPages')]
    public function test_no_page_has_kicker_labels_or_arrows_on_its_links(string $uri): void
    {
        $html = $this->get($uri)->getContent();

        $this->assertStringNotContainsString('eyebrow', $html);
        foreach (['↗', '←', '→', '&larr;', '&rarr;'] as $arrow) {
            $this->assertStringNotContainsString($arrow, $html, $uri.' still has '.$arrow);
        }
    }

    /** @return array<string, array{string}> */
    public static function publicPages(): array
    {
        return collect([
            '/', '/menus', '/menus/main-menu', '/menus/sunday-lunch', '/menus/drinks',
            '/whats-on', '/whats-on/thursday-quiz', '/whats-on/acoustic-friday', '/whats-on/sunday-folk-session',
            '/spaces', '/spaces/the-dining-room', '/spaces/the-snug',
            '/people', '/about', '/enquire', '/what-we-changed', '/built-with', '/built-with/events', '/no-such-page',
        ])->mapWithKeys(fn ($uri) => [$uri => [$uri]])->all();
    }

    /** @return array<int, array{href: string, label: string, current: bool}> */
    private function crumbs(string $uri): array
    {
        $html = $this->get($uri)->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<nav class="breadcrumbs" aria-label="Breadcrumb">(.*?)</nav>#s', $html, $nav), $uri.' has no trail');
        preg_match_all('#<li><a href="([^"]+)"( aria-current="page")?>([^<]+)</a></li>#', $nav[1], $m, PREG_SET_ORDER);

        return array_map(fn ($row) => ['href' => $row[1], 'label' => html_entity_decode($row[3]), 'current' => $row[2] !== ''], $m);
    }
}
