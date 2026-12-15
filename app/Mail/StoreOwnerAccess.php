<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class StoreOwnerAccess extends Mailable
{
    public function __construct(
        public string $ownerName,
        public string $storeName,
        public string $loginUrl,
        public string $passwordUrl,
        public int $expiresIn,
        public bool $resetPassword,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->resetPassword
            ? 'Redefina sua senha no Vendix'
            : 'Sua loja está pronta no Vendix');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.store-owner-access', text: 'emails.store-owner-access-text');
    }
}
