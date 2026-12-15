<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Call extends Model
{
    use HasFactory;
    use \App\Traits\GeneratesSlug;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Brouillon',
        self::STATUS_PUBLISHED => 'Publié',
        self::STATUS_CLOSED => 'Clos',
    ];

    protected $table = 'calls';

    protected $fillable = [
        'title',
        'slug',
        'summary',
        'body',
        'theme',
        'deadline',
        'issue_id',
        'pdf_path',
        'status',
        'published_at',
    ];

    protected $casts = [
        'deadline' => 'date',
        'published_at' => 'datetime',
    ];

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /** Appels publiés dont la date limite n'est pas dépassée (ou sans date limite). */
    public function scopeOpen($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->where(fn ($q) => $q->whereNull('deadline')->orWhere('deadline', '>=', today()->toDateString()));
    }

    /** Appels clos : statut « clos » ou date limite dépassée. */
    public function scopeClosed($query)
    {
        return $query->where(fn ($q) => $q->where('status', self::STATUS_CLOSED)
            ->orWhere(fn ($q2) => $q2->where('status', self::STATUS_PUBLISHED)->where('deadline', '<', today()->toDateString())));
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_PUBLISHED && ($this->deadline === null || ! $this->deadline->isPast() || $this->deadline->isToday());
    }
}
