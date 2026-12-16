<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Refonte E (#51) : invitation à créer son compte (lien signé, 7 jours). */
class AccountInvitation extends Mailable
{
    public function __construct(public User $invitee, public string $url, public string $roleLabel)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Invitation à rejoindre la revue Tɩ́ɩ́ŋá'));
    }

    public function content(): Content
    {
        return new Content(text: 'emails.invitation');
    }
}
