<?php

namespace App\Tags;

use App\Support\LocalEnquiry;
use Illuminate\Support\Str;
use Statamic\Tags\Tags;

class DemoEnquiry extends Tags
{
    public function index(): string
    {
        if (! LocalEnquiry::available(request())) {
            return '';
        }

        if (! session()->has('pincer_enquiry_nonce')) {
            session()->put('pincer_enquiry_nonce', Str::random(40));
        }

        $room = request()->query('room');
        $prefill = match ($room) {
            'the-dining-room' => 'dining-room',
            'the-snug' => 'snug',
            default => request()->has('event') ? 'event' : 'general',
        };

        return view('partials.demo-enquiry-form', [
            'nonce' => session('pincer_enquiry_nonce'),
            'prefill' => $prefill,
        ])->render();
    }
}
