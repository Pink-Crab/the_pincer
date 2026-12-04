<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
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
            '/spaces', '/spaces/the-dining-room', '/spaces/the-snug',
            '/people', '/about', '/enquire', '/what-we-changed', '/built-with',
        ])->mapWithKeys(fn ($uri) => [$uri => [$uri]])->all();
    }

    #[DataProvider('routes')]
    public function test_a_page_renders_with_the_fiction_notice_and_pinkcrab_footer(string $uri): void
    {
        $this->get($uri)
            ->assertOk()
            ->assertSee('Fictional demo by PinkCrab · Not a real venue', false)
            ->assertSee('is a fictional pub', false)
            ->assertSee('nothing here can be booked', false)
            ->assertSee('PINKCRAB LIMITED', false)
            ->assertSee('14867072', false)
            ->assertSee('hello@pinkcrab.co.uk', false)
            ->assertSee('created and maintained by', false)
            ->assertSee('MultiVac (In-A-Box)', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertDontSee('Book now', false);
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
}
