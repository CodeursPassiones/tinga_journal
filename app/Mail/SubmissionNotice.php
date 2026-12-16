<?php

namespace App\Mail;

use App\Models\Submission;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Notification à l'adresse de la revue : nouvelle soumission reçue (lot F). */
class SubmissionNotice extends Mailable
{
    public function __construct(public Submission $submission)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('[Soumission] :matricule : :title', ['matricule' => $this->submission->matricule, 'title' => $this->submission->title]));
    }

    public function content(): Content
    {
        return new Content(text: 'emails.submission-notice');
    }
}
