<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Refonte H (#54) : courriel générique d'une notification (titre, texte, lien vers la page). */
class NotificationMail extends Mailable
{
    public function __construct(public string $title, public string $body, public ?string $url = null, public ?string $firstname = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title.' - Tɩ́ɩ́ŋá');
    }

    public function content(): Content
    {
        return new Content(text: 'emails.notification', with: [
            'firstname' => $this->firstname,
            'body' => $this->body,
            'url' => $this->url,
        ]);
    }
}
