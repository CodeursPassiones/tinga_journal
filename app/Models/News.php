<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class News extends Model
{
    use HasFactory;
    use \App\Traits\GeneratesSlug;

    public const CATEGORY_RELEASE = 'release';
    public const CATEGORY_CALL = 'call';
    public const CATEGORY_INSTITUTIONAL = 'institutional';
    public const CATEGORY_EVENT = 'event';

    /** Catégories d'actualité (code => libellé). */
    public const CATEGORIES = [
        self::CATEGORY_RELEASE => 'Parution',
        self::CATEGORY_CALL => 'Appel',
        self::CATEGORY_INSTITUTIONAL => 'Institutionnel',
        self::CATEGORY_EVENT => 'Événement',
    ];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    protected $table = 'news';

    protected $fillable = [
        'title',
        'slug',
        'category',
        'excerpt',
        'body',
        'image_path',
        'image_credit',
        'status',
        'published_at',
        'user_id',
        'issue_id',
        'call_id',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    public function call(): BelongsTo
    {
        return $this->belongsTo(Call::class);
    }

    /** Actualités publiées et déjà parues, les plus récentes d'abord à l'usage. */
    public function scopePublished($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function scopeInCategory($query, ?string $category)
    {
        return $category && isset(self::CATEGORIES[$category]) ? $query->where('category', $category) : $query;
    }

    public function categoryLabel(): string
    {
        return __(self::CATEGORIES[$this->category] ?? self::CATEGORIES[self::CATEGORY_INSTITUTIONAL]);
    }
}
