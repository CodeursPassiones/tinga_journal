<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Message reçu par le formulaire de contact, transmis à l'adresse de la revue. */
class ContactMessageReceived extends Mailable
{
    public function __construct(public ContactMessage $contactMessage)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->contactMessage->email, $this->contactMessage->name)],
            subject: __('[Contact] :subject', ['subject' => $this->contactMessage->subject]),
        );
    }

    public function content(): Content
    {
        return new Content(text: 'emails.contact-message');
    }
}
