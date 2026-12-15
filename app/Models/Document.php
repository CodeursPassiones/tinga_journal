<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Document extends Model
{
    use HasFactory;

    public const CATEGORY_APA = 'apa';
    public const CATEGORY_TEMPLATE = 'template';
    public const CATEGORY_GRID = 'grid';
    public const CATEGORY_CHARTER = 'charter';
    public const CATEGORY_OTHER = 'other';

    public const CATEGORIES = [
        self::CATEGORY_APA => 'Normes APA',
        self::CATEGORY_TEMPLATE => 'Modèle',
        self::CATEGORY_GRID => 'Grille d\'évaluation',
        self::CATEGORY_CHARTER => 'Charte éthique',
        self::CATEGORY_OTHER => 'Autre',
    ];

    protected $table = 'documents';

    protected $fillable = [
        'label',
        'category',
        'path',
        'size',
        'position',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    public function scopeInCategory($query, string $category)
    {
        return $query->where('category', $category);
    }
}
