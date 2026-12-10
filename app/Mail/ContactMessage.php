<?php

namespace App\Mail;

use App\Http\Requests\ContactRequest;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ContactMessage extends Mailable
{
    public string $kindLabel;

    public function __construct(
        public string $name,
        public string $email,
        public string $kind,
        public string $body,
    ) {
        $this->kindLabel = ContactRequest::KINDS[$kind] ?? '기타';
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->email, $this->name)],
            subject: "[포트폴리오 문의] {$this->kindLabel} - {$this->name}",
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.contact');
    }
}
