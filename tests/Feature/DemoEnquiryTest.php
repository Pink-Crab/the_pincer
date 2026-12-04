<?php

namespace Tests\Feature;

use App\Mail\DemoEnquiryMail;
use App\Support\LocalEnquiry;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;
use Statamic\Facades\Entry;
use Statamic\Facades\GlobalSet;
use Tests\TestCase;

class DemoEnquiryTest extends TestCase
{
    /** The Snug, an entry in the spaces collection. */
    private const SNUG = '086a4678-2684-46fb-a0d2-cb382427c21b';

    private string $nonce;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('pincer.local_enquiry_enabled', true);
        $this->nonce = Str::random(40);
        RateLimiter::clear('pincer-enquiry:'.hash('sha256', '127.0.0.1'));
    }

    /** @return array<string, string> */
    private function validData(): array
    {
        return [
            '_enquiry_nonce' => $this->nonce,
            'enquiry_type' => 'general',
            'name' => 'Local Test',
            'email' => 'local-test@example.net',
            'preferred_date' => now()->addWeek()->toDateString(),
            'message' => 'This is a fictional local demo enquiry test.',
        ];
    }

    public function test_local_page_shows_a_labelled_form_and_public_host_does_not(): void
    {
        $this->get('/enquire')->assertOk()
            ->assertSee('Send a demo enquiry')
            ->assertSee('name="_enquiry_nonce"', false)
            ->assertSee('for="enquiry-email"', false);

        $this->get('http://pink-pincer.pinkcrab.space/enquire')
            ->assertOk()->assertDontSee('<form class="enquiry-form"', false);

        $this->withSession(['pincer_enquiry_nonce' => $this->nonce])
            ->post('http://pink-pincer.pinkcrab.space/demo-enquiry', $this->validData())->assertNotFound();
    }

    public function test_valid_submission_sends_one_demo_mail_to_the_fixed_inbox(): void
    {
        Mail::fake();

        $this->withSession(['pincer_enquiry_nonce' => $this->nonce])
            ->post('/demo-enquiry', $this->validData())
            ->assertRedirect('/enquire')->assertSessionHas('enquiry_sent');

        Mail::assertSentCount(1);
        Mail::assertSent(DemoEnquiryMail::class, function (DemoEnquiryMail $mail): bool {
            return $mail->hasTo(GlobalSet::findByHandle('pinkcrab_details')->inDefaultSite()->get('email'))
                && $mail->hasTo('hello@pinkcrab.co.uk')
                && str_contains($mail->envelope()->subject, 'DEMO ENQUIRY')
                && $mail->details['message'] === 'This is a fictional local demo enquiry test.';
        });
    }

    public function test_invalid_fields_and_honeypot_send_no_mail(): void
    {
        Mail::fake();

        $invalid = $this->validData();
        $invalid['email'] = 'not-an-email';
        $invalid['message'] = 'short';

        $this->withSession(['pincer_enquiry_nonce' => $this->nonce])
            ->post('/demo-enquiry', $invalid)
            ->assertSessionHasErrors(['email', 'message']);
        Mail::assertNothingSent();

        $filled = $this->validData();
        $filled['website'] = 'bot';
        $this->withSession(['pincer_enquiry_nonce' => $this->nonce])
            ->post('/demo-enquiry', $filled)->assertStatus(422);
        Mail::assertNothingSent();
    }

    public function test_missing_nonce_and_replay_send_no_extra_mail(): void
    {
        Mail::fake();

        $invalid = $this->validData();
        $invalid['_enquiry_nonce'] = '';
        $this->withSession(['pincer_enquiry_nonce' => $this->nonce])
            ->post('/demo-enquiry', $invalid)->assertSessionHasErrors('form');
        Mail::assertNothingSent();

        $this->withSession(['pincer_enquiry_nonce' => $this->nonce])
            ->post('/demo-enquiry', $this->validData())->assertRedirect('/enquire');
        $this->post('/demo-enquiry', $this->validData())->assertSessionHasErrors('form');
        Mail::assertSentCount(1);
    }

    public function test_repeated_posts_are_rate_limited(): void
    {
        Mail::fake();

        $invalid = $this->validData();
        $invalid['email'] = 'bad';
        for ($i = 0; $i < 5; $i++) {
            $this->withSession(['pincer_enquiry_nonce' => $this->nonce])
                ->post('/demo-enquiry', $invalid)->assertSessionHasErrors('email');
        }
        $this->post('/demo-enquiry', $invalid)->assertStatus(429);
        Mail::assertNothingSent();
    }

    public function test_delivery_failure_is_reported_without_claiming_success(): void
    {
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('Transport unavailable'));

        $this->withSession(['pincer_enquiry_nonce' => $this->nonce])
            ->from('/enquire')->post('/demo-enquiry', $this->validData())
            ->assertRedirect('/enquire')->assertSessionHasErrors('form')
            ->assertSessionMissing('enquiry_sent');
    }

    public function test_the_recipient_and_the_return_page_are_read_from_the_globals_not_typed_again(): void
    {
        $this->assertNull(config('pincer.enquiry_to'));
        $this->assertSame('hello@pinkcrab.co.uk', LocalEnquiry::recipient());

        $enquire = Entry::find(substr(GlobalSet::findByHandle('pub_details')->inDefaultSite()->get('enquire_link'), strlen('entry::')));
        $this->assertSame($enquire->url(), LocalEnquiry::pageUrl());

        Mail::fake();
        $this->withSession(['pincer_enquiry_nonce' => $this->nonce])
            ->post('/demo-enquiry', $this->validData())
            ->assertRedirect($enquire->url());
    }

    public function test_room_options_prefill_and_server_check_all_follow_the_spaces_collection(): void
    {
        $this->get('/enquire?room=the-snug')->assertOk()
            ->assertSee('<option value="general" >General enquiry</option>', false)
            ->assertSee('<option value="the-dining-room" >The Dining Room</option>', false)
            ->assertSee('<option value="the-snug" selected>The Snug</option>', false)
            ->assertSee('<option value="event" >An event</option>', false);

        $this->withEditedSpaces(function () {
            $snug = Entry::find(self::SNUG);
            $snug->set('title', 'The Snug Bar')->save();
            Entry::make()->collection('spaces')->slug('pin898-cellar')->published(true)
                ->data(['title' => 'The Cellar', 'capacity_seated' => 8, 'summary' => 'A test room.'])->save();

            $this->get('/enquire?room=pin898-cellar')->assertOk()
                ->assertSee('<option value="the-snug" >The Snug Bar</option>', false)
                ->assertSee('<option value="pin898-cellar" selected>The Cellar</option>', false)
                ->assertDontSee('>The Snug</option>', false);

            Mail::fake();
            $this->postType('pin898-cellar')->assertSessionHasNoErrors()->assertSessionHas('enquiry_sent');
            Mail::assertSent(DemoEnquiryMail::class, fn ($mail) => $mail->details['enquiry_type'] === 'pin898-cellar');

            Entry::query()->where('collection', 'spaces')->where('slug', 'pin898-cellar')->first()->delete();
            $this->postType('pin898-cellar')->assertSessionHasErrors('enquiry_type');
        });
    }

    public function test_general_and_event_stay_valid_and_unknown_or_old_values_are_rejected(): void
    {
        Mail::fake();

        $this->postType('general')->assertSessionHasNoErrors();
        $this->postType('event')->assertSessionHasNoErrors();
        $this->postType('the-dining-room')->assertSessionHasNoErrors();
        Mail::assertSentCount(3);

        foreach (['snug', 'dining-room', 'the-cellar', '', 'General', '../the-snug'] as $value) {
            $this->postType($value)->assertSessionHasErrors('enquiry_type');
        }
        Mail::assertSentCount(3);

        $this->flushSession();
        $this->get('/enquire?event=thursday-quiz')->assertSee('<option value="event" selected>', false);
        $this->get('/enquire?room=nowhere')->assertSee('<option value="general" selected>', false);
        $this->get('/enquire?room=event')->assertSee('<option value="general" selected>', false);
    }

    private function postType(string $type)
    {
        RateLimiter::clear('pincer-enquiry:'.hash('sha256', '127.0.0.1'));
        $nonce = Str::random(40);

        return $this->withSession(['pincer_enquiry_nonce' => $nonce])
            ->post('/demo-enquiry', ['_enquiry_nonce' => $nonce, 'enquiry_type' => $type] + $this->validData());
    }

    /** Runs a test that edits the spaces collection, then puts the content files back byte for byte. */
    private function withEditedSpaces(callable $test): void
    {
        $tree = base_path('content/trees/collections/spaces.yaml');
        $files = glob(base_path('content/collections/spaces/*.md'));
        $saved = collect([$tree, ...$files])->mapWithKeys(fn ($path) => [$path => file_get_contents($path)]);
        $title = Entry::find(self::SNUG)->get('title');

        try {
            $test();
        } finally {
            Entry::query()->where('collection', 'spaces')->where('slug', 'pin898-cellar')->get()->each->delete();
            Entry::find(self::SNUG)->set('title', $title)->save();
            foreach (array_diff(glob(base_path('content/collections/spaces/*.md')), $files) as $extra) {
                unlink($extra);
            }
            $saved->each(fn ($bytes, $path) => file_put_contents($path, $bytes));
        }
    }
}
