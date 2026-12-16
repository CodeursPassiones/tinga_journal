<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ReviewAssignment extends Model
{
    use HasFactory;

    public const STATUS_INVITED = 'invited';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_DECLINED = 'declined';
    public const STATUS_PENDING = 'pending';
    public const STATUS_REMINDED = 'reminded';
    public const STATUS_DONE = 'done';

    public const STATUSES = [
        self::STATUS_INVITED => 'Invité',
        self::STATUS_ACCEPTED => 'Accepté',
        self::STATUS_DECLINED => 'Décliné',
        self::STATUS_PENDING => 'En attente',
        self::STATUS_REMINDED => 'Relancé',
        self::STATUS_DONE => 'Rendu',
    ];

    protected $table = 'review_assignments';

    protected $fillable = [
        'submission_id',
        'reviewer_id',
        'status',
        'round',
        'due_at',
        'reminded_at',
    ];

    protected $casts = [
        'round' => 'integer',
        'due_at' => 'date',
        'reminded_at' => 'datetime',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class, 'assignment_id');
    }

    /** Rapport rendu du même évaluateur à un tour précédent (visible de lui seul). */
    public function previousReview(): ?Review
    {
        return Review::whereNotNull('submitted_at')
            ->whereHas('assignment', fn ($q) => $q->where('submission_id', $this->submission_id)
                ->where('reviewer_id', $this->reviewer_id)->where('round', '<', $this->round))
            ->latest('submitted_at')->first();
    }

    /** Invitations sans réponse définitive ou rapports attendus. */
    public function scopePending($query)
    {
        return $query->whereIn('status', [self::STATUS_INVITED, self::STATUS_ACCEPTED, self::STATUS_PENDING, self::STATUS_REMINDED]);
    }

    /** Statuts où l'évaluateur n'a pas encore répondu à l'invitation. */
    public const AWAITING_RESPONSE = [self::STATUS_INVITED, self::STATUS_PENDING, self::STATUS_REMINDED];

    public function isAwaitingResponse(): bool
    {
        return in_array($this->status, self::AWAITING_RESPONSE, true);
    }

    /** Le dossier est encore ouvert à l'évaluation (étape « En évaluation »). */
    public function submissionOpen(): bool
    {
        return $this->submission->stage === Submission::STAGE_IN_REVIEW;
    }

    /** Peut rédiger ou envoyer son rapport : invitation acceptée, rapport non rendu, dossier en évaluation. */
    public function canReview(): bool
    {
        return $this->status === self::STATUS_ACCEPTED && $this->submissionOpen();
    }

    /** Peut télécharger le manuscrit anonymisé : seulement après acceptation. */
    public function canViewManuscript(): bool
    {
        return in_array($this->status, [self::STATUS_ACCEPTED, self::STATUS_DONE], true)
            && ! in_array($this->submission->stage, [Submission::STAGE_DRAFT, Submission::STAGE_WITHDRAWN], true);
    }

    /** Rapport attendu (invitation acceptée ou en attente de réponse) et échéance dépassée. */
    public function isLate(): bool
    {
        return $this->due_at !== null && $this->due_at->lt(now()->startOfDay())
            && in_array($this->status, [self::STATUS_INVITED, self::STATUS_ACCEPTED, self::STATUS_PENDING, self::STATUS_REMINDED], true)
            && $this->submission->stage === Submission::STAGE_IN_REVIEW;
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? (string) $this->status);
    }

    public function scopeForReviewer($query, User|int $user)
    {
        return $query->where('reviewer_id', $user instanceof User ? $user->id : $user);
    }
}
