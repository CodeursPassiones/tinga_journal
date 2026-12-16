<?php

namespace App\Mail;

use App\Models\ReviewAssignment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Refonte G (#53) : invitation (ou relance) d'un évaluateur. Double aveugle : ne mentionne ni
 * auteur, ni institution, seulement le matricule, le titre et l'échéance.
 */
class ReviewerInvitation extends Mailable
{
    public function __construct(public ReviewAssignment $assignment, public bool $reminder = false)
    {
    }

    public function envelope(): Envelope
    {
        $m = $this->assignment->submission->matricule;

        return new Envelope(subject: ($this->reminder ? __('Rappel : ') : '').__('Invitation à évaluer un article (:matricule) - Tɩ́ɩ́ŋá', ['matricule' => $m]));
    }

    public function content(): Content
    {
        return new Content(text: 'emails.reviewer-invitation', with: [
            'url' => route('espace.reviews.show', $this->assignment),
            'submission' => $this->assignment->submission,
            'reviewer' => $this->assignment->reviewer,
            'reminder' => $this->reminder,
            'dueAt' => $this->assignment->due_at,
        ]);
    }
}
