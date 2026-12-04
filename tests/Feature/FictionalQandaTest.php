<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Statamic\Facades\Entry;
use Tests\TestCase;

/** The Q&A with Glynn is an ordinary, editable event entry that says plainly it is made up and cannot be attended. */
class FictionalQandaTest extends TestCase
{
    private const ENTRY_ID = '584d920f-06c2-46ac-8f08-e9ab54d0f961';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_q_and_a_is_a_one_off_entry_in_the_events_collection(): void
    {
        $entry = Entry::find(self::ENTRY_ID);

        $this->assertNotNull($entry);
        $this->assertSame('events', $entry->collectionHandle());
        $this->assertSame('event', $entry->blueprint()->handle());
        $this->assertSame('/whats-on/glynn-quelch-q-and-a', $entry->uri());
        $this->assertSame('none', $entry->get('repeats'));
        $this->assertContains('h3', $entry->blueprint()->field('practical_details')->config()['buttons']);
    }

    public function test_the_event_page_says_the_date_and_the_answers_are_not_real(): void
    {
        $this->get('/whats-on/glynn-quelch-q-and-a')
            ->assertOk()
            ->assertSee('<h1>Q&amp;A with Glynn Quelch</h1>', false)
            ->assertSee('on a fictional date', false)
            ->assertSee('This Q&amp;A never happens. The date above is made up', false)
            ->assertSee('has not said any of the answers below', false)
            ->assertSee('<h3>Who planned the site?</h3>', false)
            ->assertSee('isn’t bookable', false)
            ->assertSee('Before an rsync or SFTP deploy to production it backs up what’s about to change', false)
            ->assertDontSee('back the live site up before each deploy', false)
            ->assertSee('Its only backup is one copy of the dev site, taken by hand.', false)
            ->assertDontSee('no host, no backup,', false)
            ->assertSee('href="/built-with"', false)
            ->assertDontSee('Book now', false)
            ->assertDontSee('Buy tickets', false);
    }

    public function test_the_q_and_a_is_listed_in_date_order_until_its_fictional_date(): void
    {
        Carbon::setTestNow('2026-12-04 09:00');

        $this->get('/whats-on')
            ->assertOk()
            ->assertSeeInOrder(['Sun 7 Feb 2027', 'Q&amp;A with Glynn Quelch', 'Thu 18 Feb 2027'], false)
            ->assertSee('Nobody can attend.', false);

        Carbon::setTestNow('2027-02-11 09:00');

        $this->get('/whats-on')->assertOk()->assertDontSee('Q&amp;A with Glynn Quelch', false);
    }

    public function test_home_and_build_notes_link_to_the_q_and_a(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Ask how this site was built.', false)
            ->assertSee('href="/whats-on/glynn-quelch-q-and-a"', false);

        $this->get('/built-with')
            ->assertOk()
            ->assertSee('What MultiVac did on this site', false)
            ->assertSee('What the box does for a real site', false)
            ->assertSee('Some of that list happened on the Pincer and some didn’t.', false)
            ->assertSee('href="/whats-on/glynn-quelch-q-and-a"', false);
    }
}
