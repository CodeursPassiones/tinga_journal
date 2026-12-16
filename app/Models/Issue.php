<?php

namespace App\Models;

use App\Traits\InsensitiveLike;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Issue extends Model
{
    use HasFactory;
    use InsensitiveLike;
    protected $fillable = [
        'number',
        'publication_date',
        'title',
        'volume_id',
        'description',
        'type',
        'director',
        'cover_path',
        'full_pdf_path',
        'full_pdf_size',
        'doi',
        'status',
        'published_label',
        'display_number',
    ];

    public const TYPE_PERIODICAL = 'periodical';
    public const TYPE_SPECIAL = 'special';
    public const TYPE_PROCEEDINGS = 'proceedings';
    public const TYPE_COLLECTIVE = 'collective';

    /** Types de numéro (code => libellé). */
    public const TYPES = [
        self::TYPE_PERIODICAL => 'Numéro périodique',
        self::TYPE_SPECIAL => 'Numéro spécial',
        self::TYPE_PROCEEDINGS => 'Actes de colloque',
        self::TYPE_COLLECTIVE => 'Ouvrage collectif',
    ];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    protected $casts = [
        'full_pdf_size' => 'integer',
    ];

    /** Numéros visibles du public (l'existant est « published » par défaut). */
    public function scopeIsPublished($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopeOfType($query, ?string $type)
    {
        return $type ? $query->where('type', $type) : $query;
    }

    public function typeLabel(): string
    {
        return __(self::TYPES[$this->type] ?? self::TYPES[self::TYPE_PERIODICAL]);
    }

    // protected $casts = [
    //     'publication_date' => 'date',
    // ];
    /**
     * The storage format of the model's date columns.
     *
     * @var string
     */
    // protected $dateFormat = 'Y-m-d';

    public function volume(): BelongsTo
    {
        return $this->belongsTo(Volume::class);
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            // Obtenir le plus grand ID actuel dans la table
            $maxId = static::max('id');

            // Incrémenter cet ID pour obtenir le prochain ID disponible
            $nextId = $maxId + 1;

            // Utiliser le nouvel ID pour l'insertion
            $model->number = $nextId;
        });
    }
}
