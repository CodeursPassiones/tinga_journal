<?php

namespace App\Mail;

use App\Models\Submission;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Refonte G (#53) : décision éditoriale communiquée à l'auteur (message motivé de la rédaction). */
class SubmissionDecisionNotice extends Mailable
{
    public function __construct(public Submission $submission, public string $decision, public string $messageText)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Décision sur votre soumission :matricule - Tɩ́ɩ́ŋá', ['matricule' => $this->submission->matricule]));
    }

    public function content(): Content
    {
        return new Content(text: 'emails.submission-decision', with: [
            'url' => route('espace.submissions.show', $this->submission),
            'label' => __(Submission::DECISIONS[$this->decision] ?? $this->decision),
        ]);
    }
}
