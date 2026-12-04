<?php

namespace App\Http\Controllers;

use App\Mail\DemoEnquiryMail;
use App\Support\LocalEnquiry;
use App\Support\TurnstileVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class DemoEnquiryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless(LocalEnquiry::available($request), 404);
        $turnstile = app(TurnstileVerifier::class);
        abort_unless($turnstile->configured(), 404);

        $rateKey = 'pincer-enquiry:'.hash('sha256', $request->ip() ?? 'unknown');
        abort_if(RateLimiter::tooManyAttempts($rateKey, 5), 429);
        RateLimiter::hit($rateKey, 600);

        // A hidden field catches simple automated posts without storing their content.
        abort_if($request->filled('website'), 422);

        $turnstileToken = $request->request->get('cf-turnstile-response');
        $request->request->remove('cf-turnstile-response');
        $request->query->remove('cf-turnstile-response');
        if (! is_string($turnstileToken) || trim($turnstileToken) === '' || strlen($turnstileToken) > 2048) {
            throw ValidationException::withMessages([
                'turnstile' => 'Please complete the security check and try again.',
            ]);
        }

        $data = $request->validate([
            'enquiry_type' => ['required', Rule::in(array_keys(LocalEnquiry::types()))],
            'name' => ['required', 'string', 'max:100', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'email:rfc', 'max:254'],
            'preferred_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $nonce = $request->input('_enquiry_nonce');
        $expected = $request->session()->get('pincer_enquiry_nonce');
        if (! is_string($nonce) || ! is_string($expected) || ! hash_equals($expected, $nonce)) {
            throw ValidationException::withMessages(['form' => 'Please reload the form and try again.']);
        }

        // Claim the token before contacting Cloudflare so concurrent replays cannot both verify.
        $tokenClaim = 'pincer-turnstile-token:'.hash('sha256', $turnstileToken);
        if (! Cache::add($tokenClaim, true, now()->addMinutes(10))) {
            throw ValidationException::withMessages([
                'turnstile' => 'This security check has already been used. Please complete it again.',
            ]);
        }

        if (! $turnstile->verify($turnstileToken)) {
            throw ValidationException::withMessages([
                'turnstile' => 'The security check could not be verified. Please complete it again.',
            ]);
        }

        $claim = 'pincer-enquiry-nonce:'.hash('sha256', $nonce);
        if (! Cache::add($claim, true, now()->addMinutes(10))) {
            throw ValidationException::withMessages(['form' => 'This enquiry has already been sent. Reload the form to send another.']);
        }

        $reference = (string) Str::ulid();

        try {
            Mail::to(LocalEnquiry::recipient())->send(new DemoEnquiryMail($data, $reference));
        } catch (Throwable $exception) {
            Cache::forget($claim);
            Log::error('Pincer demo enquiry delivery failed', ['exception' => get_class($exception)]);

            return back()->withInput($request->except(['_token', '_enquiry_nonce', 'cf-turnstile-response', 'website']))
                ->withErrors(['form' => 'The demo enquiry could not be sent. Please try again later.']);
        }

        $request->session()->forget('pincer_enquiry_nonce');

        return redirect()->to(LocalEnquiry::pageUrl() ?? url()->previous())->with('enquiry_sent', $reference);
    }
}
