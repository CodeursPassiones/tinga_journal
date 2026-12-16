<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SubmissionEvent extends Model
{
    use HasFactory;

    /** Types d'événements affichés à l'auteur (les autres relèvent du journal interne de la rédaction). */
    public const AUTHOR_VISIBLE = ['submitted', 'stage_changed', 'decision', 'withdrawn', 'revisions_submitted'];

    protected $table = 'submission_events';

    protected $fillable = [
        'submission_id',
        'type',
        'text',
        'user_id',
        'data',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
