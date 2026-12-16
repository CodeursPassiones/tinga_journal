<?php

namespace App\Models;

use App\Traits\InsensitiveLike;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Article extends Model
{
    use HasFactory;
    use InsensitiveLike;

    protected $fillable = [
        'title',
        'abstract',
        'content',
        'status',
        'image_path',
        'publication_date',
        'issue_id',
        'discipline_id',
        'user_id',
        'subtitle',
        'references',
        'keywords',
        'prefix',
        'comment',
        'doi',
        'matricule',
        'state',
        'en_abstract',
        'citation',
        'title_en',
        'language',
        'pages',
        'received_at',
        'accepted_at',
        'submission_id',
        'order_in_issue',
        'doi_registered_at',
        'body',
    ];

    protected $casts = [
        'publication_date' => 'datetime',
        'received_at' => 'date',
        'accepted_at' => 'date',
        'doi_registered_at' => 'datetime',
    ];

    /**
     * Critère de publication publique : statut PUBLISHED et état VALID
     * (identique à celui des pages publiques d'articles).
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'PUBLISHED')->where('state', 'VALID');
    }

    public function isPublished(): bool
    {
        return $this->status === 'PUBLISHED' && $this->state === 'VALID';
    }

    /**
     * Matricule à afficher : celui de la soumission (TINGA-AAAA-NNNN) si l'article
     * en provient, sinon le matricule historique. La colonne `matricule` reste
     * l'identifiant interne (routes, fichiers, recherche).
     */
    public function getDisplayMatriculeAttribute(): string
    {
        return (string) ($this->submission_id ? ($this->submission?->matricule ?: $this->matricule) : $this->matricule);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function discipline(): BelongsTo
    {
        return $this->belongsTo(Discipline::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(File::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function articleUsers(): HasMany
    {
        return $this->hasMany(ArticleUser::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            // Obtenir le plus grand ID actuel dans la table
            $maxId = static::max('id');

            // Incrémenter cet ID pour obtenir le prochain ID disponible
            $nextId = $maxId + 1;

            $model->matricule = 'TINGA'.$model->issue_id.$nextId;
        });
    }
}
