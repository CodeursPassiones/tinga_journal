<?php

namespace App\Mail;

use App\Models\Submission;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Accusé de réception envoyé à l'auteur à l'envoi d'une soumission (lot F). */
class SubmissionReceived extends Mailable
{
    public function __construct(public Submission $submission)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Accusé de réception : :matricule', ['matricule' => $this->submission->matricule]));
    }

    public function content(): Content
    {
        return new Content(text: 'emails.submission-received');
    }
}
