<?php

namespace Tests\Feature;

use App\Mail\DemoEnquiryMail;
use App\Support\LocalEnquiry;
use Illuminate\Support\Facades\Http;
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
        config()->set('services.turnstile.site_key', 'test-turnstile-site-key');
        config()->set('services.turnstile.secret_key', 'test-turnstile-secret-key');
        $this->nonce = Str::random(40);
        RateLimiter::clear('pincer-enquiry:'.hash('sha256', '127.0.0.1'));
    }

    /** @return array<string, string> */
    private function validData(): array
    {
        return [
            '_enquiry_nonce' => $this->nonce,
            'cf-turnstile-response' => Str::random(40),
            'enquiry_type' => 'general',
            'name' => 'Local Test',
            'email' => 'local-test@example.net',
            'preferred_date' => now()->addWeek()->toDateString(),
            'message' => 'This is a fictional local demo enquiry test.',
        ];
    }

    public function test_local_staging_and_live_hosts_render_the_turnstile_form_and_other_hosts_do_not(): void
    {
        $this->get('/enquire')->assertOk()
            ->assertSee('Send a demo enquiry')
            ->assertSee('name="_enquiry_nonce"', false)
            ->assertSee('for="enquiry-email"', false)
            ->assertSee('id="enquiry-turnstile"', false)
            ->assertSee('data-sitekey="test-turnstile-site-key"', false);

        // This rendered HTTP request also catches malformed Blade expressions in the inline nonce script.
        $this->get('http://pink-pincer.pinkcrab.space/enquire')
            ->assertOk()
            ->assertSee('<form class="enquiry-form"', false)
            ->assertSee('id="enquiry-turnstile"', false)
            ->assertSee('data-sitekey="test-turnstile-site-key"', false);

        $this->get('https://pinkpincer.co.uk/enquire')
            ->assertOk()
            ->assertSee('<form class="enquiry-form"', false)
            ->assertSee('data-sitekey="test-turnstile-site-key"', false);

        $this->get('http://other.example/enquire')
            ->assertOk()->assertDontSee('<form class="enquiry-form"', false);

        $this->withSession(['pincer_enquiry_nonce' => $this->nonce])
            ->post('http://pink-pincer.co.uk/demo-enquiry', $this->validData())->assertNotFound();
    }

    public function test_valid_submission_sends_one_demo_mail_to_the_fixed_inbox(): void
    {
        Mail::fake();
        $this->fakeSuccessfulSiteverify();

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

    public function test_a_missing_turnstile_token_is_rejected_before_siteverify(): void
    {
        Mail::fake();
        $missing = $this->validData();
        unset($missing['cf-turnstile-response']);
        $this->withSession(['pincer_enquiry_nonce' => $this->nonce])
            ->post('/demo-enquiry', $missing)->assertSessionHasErrors('turnstile');
        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_siteverify_rejects_invalid_or_expired_tokens_without_sending_mail(): void
    {
        $this->assertTurnstileRejected([
            'success' => false,
            'hostname' => 'pink-pincer.pinkcrab.space',
            'action' => 'pincer_enquiry',
        ]);
    }

    public function test_siteverify_requires_the_expected_hostname(): void
    {
        $this->assertTurnstileRejected([
            'success' => true,
            'hostname' => 'attacker.example',
            'action' => 'pincer_enquiry',
        ]);
    }

    public function test_siteverify_requires_the_expected_action(): void
    {
        $this->assertTurnstileRejected([
            'success' => true,
            'hostname' => 'pink-pincer.pinkcrab.space',
            'action' => 'other_action',
        ]);
    }

    private function assertTurnstileRejected(array $siteverify): void
    {
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response($siteverify),
        ]);
        Mail::fake();
        $response = $this->withSession(['pincer_enquiry_nonce' => $this->nonce])
            ->post('/demo-enquiry', $this->validData());
        Mail::assertNothingSent();
        $response->assertSessionHasErrors('turnstile');

        $this->withViewErrors(['turnstile' => 'The security check could not be verified. Please complete it again.']);
        $html = view('partials.demo-enquiry-form', [
            'nonce' => $this->nonce,
            'types' => LocalEnquiry::types(),
            'prefill' => null,
            'siteKey' => 'test-turnstile-site-key',
        ])->render();
        $this->assertStringContainsString('id="enquiry-turnstile-error"', $html);
        $this->assertStringContainsString('aria-describedby="enquiry-turnstile-status enquiry-turnstile-error"', $html);
    }

    public function test_a_turnstile_token_cannot_be_replayed(): void
    {
        Mail::fake();
        $this->fakeSuccessfulSiteverify();
        $data = $this->validData();
        $data['cf-turnstile-response'] = 'single-use-token';

        $this->withSession(['pincer_enquiry_nonce' => $this->nonce])
            ->post('/demo-enquiry', $data)->assertSessionHas('enquiry_sent');
        $this->withSession(['pincer_enquiry_nonce' => $this->nonce])
            ->post('/demo-enquiry', $data)->assertSessionHasErrors('turnstile');

        Mail::assertSentCount(1);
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
        $this->fakeSuccessfulSiteverify();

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

        for ($i = 0; $i < 5; $i++) {
            $invalid = $this->validData();
            $invalid['email'] = 'bad';
            $this->withSession(['pincer_enquiry_nonce' => $this->nonce])
                ->post('/demo-enquiry', $invalid)->assertSessionHasErrors('email');
        }
        $limited = $this->validData();
        $limited['email'] = 'bad';
        $this->post('/demo-enquiry', $limited)->assertStatus(429);
        Mail::assertNothingSent();
    }

    public function test_a_mail_failure_is_logged_not_shown(): void
    {
        $this->fakeSuccessfulSiteverify();
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('Transport unavailable'));

        $this->withSession(['pincer_enquiry_nonce' => $this->nonce])
            ->from('/enquire')->post('/demo-enquiry', $this->validData())
            ->assertRedirect('/enquire')->assertSessionHas('enquiry_sent')->assertSessionHasNoErrors();
    }

    public function test_siteverify_accepts_the_live_hostname(): void
    {
        Mail::fake();
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => true,
                'hostname' => 'pinkpincer.co.uk',
                'action' => 'pincer_enquiry',
            ]),
        ]);

        $this->withSession(['pincer_enquiry_nonce' => $this->nonce])
            ->post('/demo-enquiry', $this->validData())->assertSessionHas('enquiry_sent');
    }

    public function test_the_recipient_and_the_return_page_are_read_from_the_globals_not_typed_again(): void
    {
        $this->fakeSuccessfulSiteverify();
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
        $this->fakeSuccessfulSiteverify();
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
        $this->fakeSuccessfulSiteverify();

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

    private function fakeSuccessfulSiteverify(): void
    {
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => true,
                'hostname' => 'pink-pincer.pinkcrab.space',
                'action' => 'pincer_enquiry',
            ]),
        ]);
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
