<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Outside local and testing, with PINCER_LOCAL_ENQUIRY_ENABLED off, the enquiry page answers 404, nothing links to it
 * and the form endpoint refuses posts. With it on, the live site shows the page and its Turnstile form.
 */
class EnquiryProductionGateTest extends TestCase
{
    /** Pages that link to the enquiry page in the demo, through the nav button or a "Make an enquiry" band. */
    private const LINKING_PAGES = ['/', '/about', '/spaces/the-snug', '/whats-on', '/whats-on/glynn-quelch-q-and-a'];

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('pincer.local_enquiry_enabled', false);
        config()->set('services.turnstile.site_key', 'test-turnstile-site-key');
        config()->set('services.turnstile.secret_key', 'test-turnstile-secret-key');
        RateLimiter::clear('pincer-enquiry:'.hash('sha256', '127.0.0.1'));
    }

    /** @return array<string, array{string}> */
    public static function hiddenEnvironments(): array
    {
        return ['production' => ['production'], 'staging' => ['staging']];
    }

    #[DataProvider('hiddenEnvironments')]
    public function test_the_enquiry_page_and_its_variants_answer_404(string $environment): void
    {
        $this->app->detectEnvironment(fn () => $environment);

        foreach (['/enquire', '/enquire/', '/ENQUIRE', '/enquire?room=the-snug', '/enquire?event=thursday-quiz'] as $uri) {
            $this->get($uri)->assertNotFound()
                ->assertDontSee('<form class="enquiry-form"', false)
                ->assertDontSee('href="/enquire', false);
        }
    }

    #[DataProvider('hiddenEnvironments')]
    public function test_no_page_links_to_the_enquiry_page(string $environment): void
    {
        $this->app->detectEnvironment(fn () => $environment);

        foreach (self::LINKING_PAGES as $uri) {
            $this->get($uri)->assertOk()
                ->assertDontSee('href="/enquire', false)
                ->assertDontSee('Make an enquiry', false)
                ->assertDontSee('<section class="cta">', false);
        }
    }

    #[DataProvider('hiddenEnvironments')]
    public function test_a_post_to_the_form_endpoint_is_refused_and_sends_nothing(string $environment): void
    {
        $this->app->detectEnvironment(fn () => $environment);
        // CSRF checks only skip themselves under testing; turn them off so the controller's own 404 is what answers.
        $this->withoutMiddleware(PreventRequestForgery::class);
        Mail::fake();
        $nonce = Str::random(40);

        $this->withSession(['pincer_enquiry_nonce' => $nonce])->post('/demo-enquiry', [
            '_enquiry_nonce' => $nonce,
            'enquiry_type' => 'general',
            'name' => 'Production Gate Test',
            'email' => 'gate-test@example.net',
            'message' => 'This post must be refused outside the local demo.',
        ])->assertNotFound();

        Mail::assertNothingSent();
    }

    public function test_production_with_the_form_enabled_shows_the_page_form_and_links_on_the_live_host(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config()->set('pincer.local_enquiry_enabled', true);

        $this->get('https://pinkpincer.co.uk/enquire')->assertOk()
            ->assertSee('<form class="enquiry-form"', false)
            ->assertSee('data-sitekey="test-turnstile-site-key"', false);
        $this->get('https://pinkpincer.co.uk/')->assertOk()->assertSee('href="/enquire"', false);
    }

    public function test_the_local_demo_keeps_its_page_form_and_links(): void
    {
        config()->set('pincer.local_enquiry_enabled', true);
        $this->get('/enquire')->assertOk()
            ->assertSee('<form class="enquiry-form"', false)
            ->assertSee('Fictional demo by PinkCrab', false);

        foreach (self::LINKING_PAGES as $uri) {
            $this->get($uri)->assertOk()->assertSee('href="/enquire"', false);
        }
        $this->get('/spaces/the-snug')->assertSee('href="/enquire?room=the-snug"', false);
        $this->get('/whats-on/glynn-quelch-q-and-a')->assertSee('<section class="cta">', false);
    }
}
