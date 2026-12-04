<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DemoEnquiryMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param array<string, string|null> $details */
    public function __construct(
        public array $details,
        public string $reference,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[DEMO ENQUIRY – The Pink Pincer, fictional] Local form test');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.demo-enquiry');
    }
}
