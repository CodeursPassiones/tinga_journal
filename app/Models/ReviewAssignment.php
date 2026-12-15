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
        'due_at',
        'reminded_at',
    ];

    protected $casts = [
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

    /** Invitations sans réponse définitive ou rapports attendus. */
    public function scopePending($query)
    {
        return $query->whereIn('status', [self::STATUS_INVITED, self::STATUS_ACCEPTED, self::STATUS_PENDING, self::STATUS_REMINDED]);
    }

    public function scopeForReviewer($query, User|int $user)
    {
        return $query->where('reviewer_id', $user instanceof User ? $user->id : $user);
    }
}
