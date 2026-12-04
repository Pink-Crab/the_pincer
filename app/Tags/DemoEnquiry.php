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

        $types = LocalEnquiry::types();

        return view('partials.demo-enquiry-form', [
            'nonce' => session('pincer_enquiry_nonce'),
            'types' => $types,
            'prefill' => LocalEnquiry::prefill(request(), $types),
        ])->render();
    }
}
