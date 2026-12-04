<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Statamic\Facades\Entry;
use Tests\TestCase;

/** The talk night with Glynn is an ordinary, editable event entry, written as a pub listing that says plainly it is made up. */
class FictionalTalkNightTest extends TestCase
{
    private const ENTRY_ID = '584d920f-06c2-46ac-8f08-e9ab54d0f961';

    private const TITLE = 'Talk night with Glynn Quelch of PinkCrab (fictional)';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_talk_night_is_a_one_off_entry_in_the_events_collection(): void
    {
        $entry = Entry::find(self::ENTRY_ID);

        $this->assertNotNull($entry);
        $this->assertSame('events', $entry->collectionHandle());
        $this->assertSame('event', $entry->blueprint()->handle());
        $this->assertSame('/whats-on/glynn-quelch-q-and-a', $entry->uri());
        $this->assertSame('none', $entry->get('repeats'));
        $this->assertSame(self::TITLE, $entry->get('title'));
    }

    public function test_the_listing_says_it_is_made_up_and_cannot_be_booked(): void
    {
        $this->get('/whats-on/glynn-quelch-q-and-a')
            ->assertOk()
            ->assertSee('<h1>'.self::TITLE.'</h1>', false)
            ->assertSee('<li><a href="/whats-on/glynn-quelch-q-and-a" aria-current="page">'.self::TITLE.'</a></li>', false)
            ->assertSee('on a fictional date', false)
            ->assertSee('This listing is made up. The date is fictional, Glynn isn’t booked, there are no tickets and nobody can turn up.', false)
            ->assertSee('isn’t bookable', false)
            ->assertDontSee('Book now', false)
            ->assertDontSee('Buy tickets', false);
    }

    public function test_the_listing_covers_the_whole_journey_in_a_pub_listing_voice(): void
    {
        $this->get('/whats-on/glynn-quelch-q-and-a')
            ->assertOk()
            ->assertSeeInOrder([
                '<p><strong>Planning. </strong>',
                '<strong>Building. </strong>',
                '<strong>Content. </strong>',
                '<strong>Looking after a site. </strong>',
                '<strong>Backups. </strong>',
                '<strong>Marketing and measuring. </strong>',
            ], false)
            ->assertSee('No email goes out until the owner approves it.', false)
            ->assertSee('href="/built-with"', false);
    }

    public function test_the_listing_is_not_an_interview_or_a_transcript(): void
    {
        $html = $this->get('/whats-on/glynn-quelch-q-and-a')->assertOk()->getContent();
        $start = strpos($html, '<section class="prose">');
        $this->assertNotFalse($start);
        $listing = substr($html, $start, strpos($html, '</section>', $start) - $start);

        $this->assertStringContainsString('This listing is made up.', $listing);
        $this->assertStringNotContainsString('<h3>', $listing);
        $this->assertStringNotContainsString('?', $listing);
        $this->assertStringNotContainsString('Q&amp;A', $html);
        $this->assertStringNotContainsString('answers', $listing);
        $this->assertStringNotContainsString('“', $listing);
        $this->assertStringNotContainsString('Glynn says', $listing);
    }

    public function test_the_backups_are_sold_as_what_the_box_does_without_claiming_an_automatic_pincer_run(): void
    {
        $this->get('/whats-on/glynn-quelch-q-and-a')
            ->assertOk()
            ->assertSee('MultiVac planned, built and tested the Pincer this way on the dev box, and its dev site already has a backup.', false)
            ->assertSee('The box backs a dev site up whenever the owner asks, or automatically every night and after a big change.', false)
            ->assertDontSee('hasn’t happened to the Pincer', false)
            ->assertDontSee('automatic dev backups are off', false)
            ->assertDontSee('no production backup', false)
            ->assertSee('Before an rsync or SFTP deploy to production the box backs up what’s about to change, and if that backup fails nothing goes out unless the owner says so.', false)
            ->assertDontSee('back the live site up before each deploy', false)
            ->assertDontSee('The Pincer is backed up', false)
            ->assertDontSee('daily backup', false);
    }

    public function test_the_talk_night_is_listed_in_date_order_until_its_fictional_date(): void
    {
        Carbon::setTestNow('2026-12-04 09:00');

        $this->get('/whats-on')
            ->assertOk()
            ->assertSeeInOrder(['Sun 7 Feb 2027', self::TITLE, 'Thu 18 Feb 2027'], false)
            ->assertSee('Not bookable.', false);

        Carbon::setTestNow('2027-02-11 09:00');

        $this->get('/whats-on')->assertOk()->assertDontSee(self::TITLE, false);
    }

    public function test_home_and_build_notes_link_to_the_talk_listing(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('A night on how this site was made.', false)
            ->assertSee('See the talk listing', false)
            ->assertDontSee('Read the Q&amp;A', false)
            ->assertSee('href="/whats-on/glynn-quelch-q-and-a"', false);

        $this->get('/built-with')
            ->assertOk()
            ->assertSee('What MultiVac did on this site', false)
            ->assertSee('What the box does for a real site', false)
            ->assertSee('Its dev site has a backup too.', false)
            ->assertSee('made-up talk night in the pub diary', false)
            ->assertDontSee('made-up Q&amp;A in the pub diary', false)
            ->assertSee('href="/whats-on/glynn-quelch-q-and-a"', false);
    }
}
