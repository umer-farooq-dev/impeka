<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CartReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        private readonly string $customerName,
        private readonly string $subjectLine,
        private readonly string $reminderText,
        private readonly int $itemCount,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(view: 'email-templates.cart-reminder', with: [
            'customerName' => $this->customerName,
            'reminderMessage' => $this->reminderText,
            'itemCount' => $this->itemCount,
            'cartUrl' => route('shop-cart'),
        ]);
    }
}
