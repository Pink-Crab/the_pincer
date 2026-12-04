<?php

namespace Tests\Feature;

use App\Mail\DemoEnquiryMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class DemoEnquiryTest extends TestCase
{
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
            return $mail->hasTo('hello@pinkcrab.co.uk')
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
}
