<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BirthdayOfferMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        private readonly string $customerName,
        private readonly string $couponCode,
        private readonly string $expiresOn,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: translate('Happy birthday from').' '.getWebConfig(name: 'company_name'));
    }

    public function content(): Content
    {
        return new Content(view: 'email-templates.birthday-offer', with: [
            'customerName' => $this->customerName,
            'couponCode' => $this->couponCode,
            'expiresOn' => $this->expiresOn,
            'shopUrl' => route('home'),
        ]);
    }
}
