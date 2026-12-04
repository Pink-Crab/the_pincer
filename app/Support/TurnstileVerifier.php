<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

final class TurnstileVerifier
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    private const EXPECTED_HOSTNAME = 'pink-pincer.pinkcrab.space';

    private const EXPECTED_ACTION = 'pincer_enquiry';

    public function configured(): bool
    {
        return $this->siteKey() !== null && $this->secretKey() !== null;
    }

    public function siteKey(): ?string
    {
        $key = config('services.turnstile.site_key');

        return is_string($key) && trim($key) !== '' ? trim($key) : null;
    }

    public function verify(string $token): bool
    {
        $secret = $this->secretKey();
        if ($secret === null) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->connectTimeout(3)
                ->timeout(5)
                ->post(self::VERIFY_URL, [
                    'secret' => $secret,
                    'response' => $token,
                ]);
        } catch (\Throwable) {
            return false;
        }

        $result = $response->json();

        return $response->successful()
            && is_array($result)
            && ($result['success'] ?? false) === true
            && ($result['hostname'] ?? null) === self::EXPECTED_HOSTNAME
            && ($result['action'] ?? null) === self::EXPECTED_ACTION;
    }

    private function secretKey(): ?string
    {
        $secret = config('services.turnstile.secret_key');

        return is_string($secret) && trim($secret) !== '' ? trim($secret) : null;
    }
}
