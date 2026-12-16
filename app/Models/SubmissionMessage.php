<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SubmissionMessage extends Model
{
    use HasFactory;

    protected $table = 'submission_messages';

    public const THREAD_AUTHOR = 'author';
    public const THREAD_REVIEWER = 'reviewer';

    protected $fillable = [
        'submission_id',
        'thread',
        'assignment_id',
        'user_id',
        'text',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function scopeAuthorThread($query)
    {
        return $query->where('thread', self::THREAD_AUTHOR);
    }

    public function scopeReviewerThread($query, ReviewAssignment|int $assignment)
    {
        return $query->where('thread', self::THREAD_REVIEWER)
            ->where('assignment_id', $assignment instanceof ReviewAssignment ? $assignment->id : $assignment);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
