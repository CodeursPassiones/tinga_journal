<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Event extends Model
{
    use HasFactory;
    use \App\Traits\GeneratesSlug;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    protected $table = 'events';

    protected $fillable = [
        'title',
        'slug',
        'type',
        'description',
        'publication_note',
        'image_path',
        'image_credit',
        'starts_at',
        'ends_at',
        'schedule',
        'location',
        'entry',
        'contact',
        'registration_url',
        'status',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function speakers(): HasMany
    {
        return $this->hasMany(EventSpeaker::class)->orderBy('position');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(EventAttachment::class)->orderBy('position');
    }

    public function scopePublished($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /** À venir : pas encore terminé (fin, sinon début, dans le futur). */
    public function scopeUpcoming($query)
    {
        return $query->published()->whereRaw('COALESCE(ends_at, starts_at) >= ?', [now()]);
    }

    public function scopePast($query)
    {
        return $query->published()->whereRaw('COALESCE(ends_at, starts_at) < ?', [now()]);
    }

    public function isUpcoming(): bool
    {
        $end = $this->ends_at ?? $this->starts_at;

        return $end !== null && $end->greaterThanOrEqualTo(now());
    }

    /** Contact affiché : champ de l'événement, sinon courriel de la revue. */
    public function contactOrDefault(): ?string
    {
        return $this->contact ?: tinga_setting('journal.email');
    }
}
